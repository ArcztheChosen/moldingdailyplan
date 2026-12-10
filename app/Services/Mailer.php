<?php

declare(strict_types=1);

/**
 * Sends email through an SMTP server, here Google Workspace (smtp.gmail.com, 587 + STARTTLS, or 465 + TLS), with
 * AUTH LOGIN and the account's App Password (the user, 2026-12-10: email for the alerts). Plain PHP, no library: the
 * stream + OpenSSL of PHP 8.2. Settings come from .env only (MAIL_HOST, MAIL_PORT, MAIL_USER, MAIL_PASS, MAIL_FROM,
 * MAIL_FROM_NAME); nothing here prints them.
 */
final class Mailer
{
    private const KEYS = ['MAIL_HOST', 'MAIL_PORT', 'MAIL_USER', 'MAIL_PASS'];

    /** The .env keys still empty; [] = ready to send. */
    public static function missing(): array
    {
        return array_values(array_filter(self::KEYS, fn (string $k) => trim((string) env($k, '')) === ''));
    }

    /**
     * One message to every address in $to (each gets the same email, all in To:). Text, and HTML when given; $inline =
     * pictures the HTML shows as src="cid:KEY" (KEY => file), sent inside the email.
     * @param list<string> $to
     * @param array<string,string> $inline
     * @throws RuntimeException with the server's answer when a step fails (the password is never in it)
     */
    public static function send(array $to, string $subject, string $text, ?string $html = null, array $inline = []): void
    {
        if ($missing = self::missing()) {
            throw new RuntimeException('Email is not set up: fill ' . implode(', ', $missing) . ' in .env.');
        }
        $to = array_values(array_filter(array_map('trim', $to), fn (string $a) => filter_var($a, FILTER_VALIDATE_EMAIL) !== false));
        if ($to === []) {
            throw new RuntimeException('No valid email address to send to.');
        }
        $host = (string) env('MAIL_HOST');
        $port = (int) env('MAIL_PORT');
        $user = (string) env('MAIL_USER');
        $from = (string) env('MAIL_FROM', $user);
        $name = (string) env('MAIL_FROM_NAME', (require __DIR__ . '/../Config/app.php')['name']);

        $smtp = @stream_socket_client(($port === 465 ? 'tls://' : 'tcp://') . $host . ':' . $port, $errno, $error, 15);
        if ($smtp === false) {
            throw new RuntimeException("Could not reach $host:$port ($error).");
        }
        stream_set_timeout($smtp, 20);
        try {
            self::expect($smtp, null, 220);
            $me = gethostname() ?: 'localhost';
            self::expect($smtp, "EHLO $me", 250);
            if ($port !== 465) {
                self::expect($smtp, 'STARTTLS', 220);
                if (!stream_socket_enable_crypto($smtp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new RuntimeException('Could not start TLS with ' . $host . '.');
                }
                self::expect($smtp, "EHLO $me", 250);
            }
            self::expect($smtp, 'AUTH LOGIN', 334);
            self::expect($smtp, base64_encode($user), 334);
            // Google shows an App Password in groups ("abcd efgh ijkl mnop"); it is 16 letters with no spaces
            self::expect($smtp, base64_encode(str_replace(' ', '', (string) env('MAIL_PASS'))), 235, 'AUTH (password hidden)');
            self::expect($smtp, "MAIL FROM:<$from>", 250);
            foreach ($to as $address) {
                self::expect($smtp, "RCPT TO:<$address>", 250);
            }
            self::expect($smtp, 'DATA', 354);
            self::expect($smtp, self::message($from, $name, $to, $subject, $text, $html, $inline) . "\r\n.", 250);
            fwrite($smtp, "QUIT\r\n");
        } finally {
            fclose($smtp);
        }
    }

    /** Sends one line (null = only read) and checks the reply code; a reply may span lines ("250-…" … "250 …"). */
    private static function expect($smtp, ?string $line, int $code, ?string $label = null): void
    {
        if ($line !== null) {
            fwrite($smtp, $line . "\r\n");
        }
        $reply = '';
        while (($got = fgets($smtp, 1024)) !== false) {
            $reply .= $got;
            if (strlen($got) < 4 || $got[3] !== '-') {
                break;
            }
        }
        if ((int) substr($reply, 0, 3) !== $code) {
            $step = $label ?? ($line === null ? 'connect' : strtok($line, ' :'));
            throw new RuntimeException("$step: " . (trim($reply) !== '' ? trim($reply) : 'no answer from the mail server'));
        }
    }

    /**
     * Headers + body; every part base64 (UTF-8 safe, no long lines, and no line starts with "." so no dot-stuffing).
     * Text only; or multipart/alternative (text + HTML); or with pictures, multipart/related around it.
     */
    private static function message(string $from, string $name, array $to, string $subject, string $text, ?string $html, array $inline = []): string
    {
        $word = fn (string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
        $head = [
            'Date: ' . date('r'),
            'From: ' . $word($name) . " <$from>",
            'To: ' . implode(', ', $to),
            'Subject: ' . $word($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . "@$domain>",
            'MIME-Version: 1.0',
        ];
        $b64 = fn (string $body) => rtrim(chunk_split(base64_encode($body), 76, "\r\n"));
        $part = fn (string $type, string $body) => "Content-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $b64($body);
        $multi = function (string $kind, array $parts): string {
            $b = 'b' . bin2hex(random_bytes(8));
            return "Content-Type: multipart/$kind; boundary=\"$b\"\r\n\r\n--$b\r\n" . implode("\r\n--$b\r\n", $parts) . "\r\n--$b--";
        };

        $body = $html === null ? $part('text/plain', $text) : $multi('alternative', [$part('text/plain', $text), $part('text/html', $html)]);
        if ($html !== null && $inline !== []) {
            $parts = [$body];
            foreach ($inline as $cid => $file) {
                $data = @file_get_contents($file);
                if ($data === false) {
                    continue; // a missing picture: the email still goes, without it
                }
                $type = (getimagesize($file)['mime'] ?? '') ?: 'application/octet-stream';
                $parts[] = "Content-Type: $type; name=\"" . basename($file) . "\"\r\nContent-Transfer-Encoding: base64\r\nContent-ID: <$cid>\r\nContent-Disposition: inline; filename=\"" . basename($file) . "\"\r\n\r\n" . $b64($data);
            }
            $body = $multi('related', $parts);
        }
        [$type, $rest] = explode("\r\n", $body, 2);

        return implode("\r\n", [...$head, $type]) . "\r\n" . $rest;
    }
}
