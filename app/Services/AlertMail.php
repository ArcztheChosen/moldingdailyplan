<?php

declare(strict_types=1);

/**
 * The alert email (the user, 2026-12-10): one per "Different from plan" machine, sent once. Subject "1S3B MATERIAL
 * MISMATCH (Day Shift)" (the user's own words, the one place besides the popup and its voice that says Mismatch), and the
 * shift's plan Excel email. MailJobs finds and sends them every minute; the receivers are alert_email_receivers (045).
 */
final class AlertMail
{
    /** "1S3B MATERIAL MISMATCH (Day Shift)" (the user 2026-12-10); $shiftKey = Shift::DAY or Shift::NIGHT. */
    public static function subject(string $machine, string $shiftKey): string
    {
        return trim($machine) . ' MATERIAL MISMATCH (' . ($shiftKey === Shift::NIGHT ? 'Night' : 'Day') . ' Shift)'; // the code as written (10AS18iA)
    }

    /**
     * Who gets the alert email and for which lines (alert_email_receivers, migration 045; grid C, the user 2026-12-10).
     * @return list<array{email:string, lines:list<int>}>|null null = the table is missing (run 045)
     */
    public static function receivers(): ?array
    {
        try {
            $rows = Database::connection()->query('SELECT email, line_ids FROM alert_email_receivers ORDER BY id')->fetchAll();
        } catch (PDOException) {
            return null;
        }

        return array_map(fn (array $r) => ['email' => $r['email'], 'lines' => array_values(array_filter(array_map('intval', explode(',', $r['line_ids']))))], $rows);
    }

    /**
     * Replaces the whole list with the posted grid. Returns an error text, or null when saved.
     * @param array<array{email?:mixed, lines?:mixed}> $rows
     */
    public static function saveReceivers(array $rows, array $lineIds, int $userId): ?string
    {
        $keep = [];
        foreach ($rows as $row) {
            $email = strtolower(trim(is_string($row['email'] ?? null) ? $row['email'] : ''));
            if ($email === '') {
                continue;
            }
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
                return "\"$email\" is not an email address.";
            }
            $lines = array_values(array_intersect($lineIds, array_map('intval', (array) ($row['lines'] ?? []))));
            $keep[$email] = implode(',', $lines); // the same address twice: the last row wins
        }
        $db = Database::connection();
        try {
            $db->beginTransaction();
            $db->exec('DELETE FROM alert_email_receivers');
            $add = $db->prepare('INSERT INTO alert_email_receivers (email, line_ids, updated_by) VALUES (?, ?, ?)');
            foreach ($keep as $email => $lines) {
                $add->execute([$email, $lines, $userId]);
            }
            $db->commit();
        } catch (PDOException) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return 'Not saved. Run database/migrations/045_alert_email_receivers.sql first, then try again.';
        }

        return null;
    }

    /** A made-up alert to show the look (Send a test, tests/mail_check.php --sample). */
    public static function sample(string $machine = '1S3B'): array
    {
        $shift = Shift::current();

        return [
            'machine' => strtoupper($machine), 'line' => 'Line 1', 'shift_key' => $shift['key'],
            'shift' => ucfirst($shift['key']) . ' shift · ' . date('M j', strtotime($shift['date'])),
            'part_code' => 'SAMPLE-00 #1', 'part_name' => 'SAMPLE PART', 'plan_material' => 'PP SUPOL HT940H 1001 NATURAL',
            'loaded_material' => 'PS HI STYRON 438 NATURAL', 'mh' => 'Sample MH', 'it_operator' => 'Sample IT Operator', 'loaded_at' => date('M j, Y H:i'),
        ];
    }

    /** Sends the sample alert to $to; null = sent, else the reason. */
    public static function sendSample(array $to, string $machine = '1S3B'): ?string
    {
        $a = self::sample($machine);
        [$text, $html] = self::body($a);
        try {
            Mailer::send($to, self::subject($a['machine'], $a['shift_key']), "SAMPLE ONLY: made-up data to see the look.\n\n" . $text,
                '<p style="font-family:Arial,sans-serif;color:#b45309"><b>SAMPLE ONLY</b>: made-up data to see the look.</p>' . $html);
        } catch (RuntimeException $e) {
            return $e->getMessage();
        }

        return null;
    }

    /**
     * Text and HTML of one alert (no link to the app). Design B2 (the user 2026-12-10): a blue title bar, the red banner
     * with the machine, Plan vs Loaded material side by side, a details table, then the signature (see frame()).
     * @param array{machine:string, line:string, shift:string, shift_key:string, part_code:?string, part_name:?string, plan_material:?string,
     *              loaded_material:?string, mh:?string, it_operator?:?string, loaded_at:?string} $a
     * @return array{0:string,1:string} [text, html]
     */
    public static function body(array $a): array
    {
        $plan = $a['plan_material'] ?? '—';
        $loaded = $a['loaded_material'] ?? '—';
        $details = [
            'Part Code'   => $a['part_code'] ?? '—',
            'Part name'   => $a['part_name'] ?? '—',
            'MH'          => $a['mh'] ?? '—',
            'IT Operator' => $a['it_operator'] ?? '—',
            'Loaded at'   => $a['loaded_at'] ?? '—',
        ];

        if (isset($a['cause'])) {
            $details = ['Cause' => $a['cause']] + $details;
        }

        $text = "{$a['machine']} · Material mismatch\n{$a['line']} · {$a['shift']}\n\n"
            . str_pad('Plan material', 16) . ": $plan\n" . str_pad('Loaded material', 16) . ": $loaded\n";
        foreach ($details as $label => $value) {
            $text .= str_pad($label, 16) . ": $value\n";
        }

        $e = fn (?string $s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $box = fn (string $label, string $value, string $border, string $color) => '<td width="50%" valign="top" style="padding:0 5px">'
            . '<div style="border:1px solid ' . $border . ';border-radius:8px;padding:10px 12px">'
            . '<div style="font-size:11px;color:#71717a;margin-bottom:4px">' . $label . '</div>'
            . '<div style="font-size:14px;color:' . $color . ';font-weight:bold">' . $e($value) . '</div></div></td>';
        $rows = '';
        foreach ($details as $label => $value) {
            $rows .= '<tr><td width="34%" style="padding:5px 0;color:#71717a;border-bottom:1px solid #f4f4f5">' . $label . '</td>'
                . '<td style="padding:5px 0;border-bottom:1px solid #f4f4f5">' . $e($value) . '</td></tr>';
        }
        $inner = self::banner($a['machine'] . ' · Material mismatch', $a['line'] . ' · ' . $a['shift'], '#fef2f2', '#b91c1c')
            . '<table width="100%" cellpadding="0" cellspacing="0" style="margin:12px 0"><tr>'
            . $box('Plan material', $plan, '#e4e4e7', '#111111') . $box('Loaded material', $loaded, '#fca5a5', '#dc2626')
            . '</tr></table>'
            . '<table width="100%" cellpadding="0" cellspacing="0" style="font-size:13px">' . $rows . '</table>';

        return self::frame('Alert', $text, $inner);
    }

    /** "PLAN DAY SHIFT DEC 11" (the plan Excel email, 2026-12-10). */
    public static function planSubject(array $shift): string
    {
        return strtoupper('Plan ' . ($shift['key'] === Shift::NIGHT ? 'night' : 'day') . ' shift ' . date('M j', strtotime($shift['date'])));
    }

    /** The plan Excel email (sent at 7:00 / 19:00 once the shift's plan is Verified, the user 2026-12-10); the file is attached. */
    public static function planBody(array $shift, string $verifiedBy, string $file): array
    {
        $label = ($shift['key'] === Shift::NIGHT ? 'Night' : 'Day') . ' shift · ' . date('M j, Y', strtotime($shift['date']));
        $text = "Plan · $label\nVerified by $verifiedBy\n\nThe plan of every line is attached: $file\n";
        $e = fn (?string $s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $inner = self::banner('Plan · ' . $label, 'Verified by ' . $verifiedBy, '#eff6ff', '#0b5394')
            . '<p style="margin:12px 0 0;font-size:14px">The plan of every line is attached: <b>' . $e($file) . '</b></p>';

        return self::frame('Plan', $text, $inner);
    }

    /** "LOADED MATERIAL (Day Shift) DEC 11": the shift-end Loaded email (the user 2026-12-11). */
    public static function loadedSubject(array $shift): string
    {
        return 'LOADED MATERIAL (' . ($shift['key'] === Shift::NIGHT ? 'Night' : 'Day') . ' Shift) ' . strtoupper(date('M j', strtotime($shift['date'])));
    }

    /** The Loaded email body: how many sacks, kg and machines; the Loaded Excel of the shift is attached. */
    public static function loadedBody(array $shift, int $sacks, float $kg, int $machines, string $file): array
    {
        $label = ($shift['key'] === Shift::NIGHT ? 'Night shift · 19:00 to 07:00' : 'Day shift · 07:00 to 19:00') . ' · ' . date('M j, Y', strtotime($shift['date']));
        $sum = number_format($sacks) . ' sack' . ($sacks === 1 ? '' : 's') . ' · ' . number_format($kg, 2) . ' kg · ' . $machines . ' machine' . ($machines === 1 ? '' : 's');
        $text = "Loaded material · $label\n$sum\n\nEvery sack loaded into the machines, all lines, is attached: $file\n";
        $e = fn (?string $s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $inner = self::banner('Loaded material · ' . $label, $sum, '#eff6ff', '#0b5394')
            . '<p style="margin:12px 0 0;font-size:14px">Every sack loaded into the machines, all lines, is attached: <b>' . $e($file) . '</b></p>';

        return self::frame('Loaded', $text, $inner);
    }

    /** The colored box on top: a big title and a line under it. */
    private static function banner(string $title, string $sub, string $bg, string $color): string
    {
        $e = fn (?string $s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

        return '<table width="100%" cellpadding="0" cellspacing="0"><tr><td style="background:' . $bg . ';border-radius:8px;padding:12px 14px;color:' . $color . '">'
            . '<div style="font-size:22px;font-weight:bold">' . $e($title) . '</div><div>' . $e($sub) . '</div></td></tr></table>';
    }

    /**
     * Every email's frame: the blue title bar ("TRC Molding Daily Plan · $kind"), the inside, "Automatic alert, do not
     * reply.", then the signature like the user's own: the TRC logo (mail_logo, LINKED: a picture packed inside the email
     * shows in Gmail as a "noname" attachment), a gray line, mail_signature, and the Gmail icon (mail_icon) as a mailto link.
     * Tables + inline styles only, so Gmail and Outlook show it alike.
     * @return array{0:string,1:string} [text, html]
     */
    private static function frame(string $kind, string $text, string $inner): array
    {
        $app = require __DIR__ . '/../Config/app.php';
        $sign = $app['mail_signature'] ?? [];
        $e = fn (?string $s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $https = fn (string $key) => str_starts_with($u = trim((string) ($app[$key] ?? '')), 'https://') && filter_var($u, FILTER_VALIDATE_URL) ? $u : '';
        $logo = $https('mail_logo');
        $icon = $https('mail_icon');
        $sender = (string) (env('MAIL_FROM') ?: env('MAIL_USER', ''));
        $note = 'Automatic ' . ($kind === 'Alert' ? 'alert' : 'email') . ', do not reply.';

        $signLines = '';
        foreach ($sign as $i => $line) {
            // a zero-width space after the first character stops Gmail from turning the phone number into a blue link
            $shown = preg_match('/^\(?\d/', $line) ? mb_substr($line, 0, 1) . '&#8203;' . $e(mb_substr($line, 1)) : $e($line);
            $signLines .= '<div style="font-size:' . ($i < 2 ? '15px' : '13px') . ';color:#111;line-height:1.35">' . $shown . '</div>';
        }
        if ($icon !== '' && $sender !== '') { // the Gmail icon: mailto opens Gmail's compose popup (the user: "popup nalang")
            $signLines .= '<div style="padding-top:4px"><a href="mailto:' . $e($sender) . '"><img src="' . $e($icon) . '" width="16" alt="Email" style="display:block;border:0;width:16px;height:auto"></a></div>';
        }

        $html = '<table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;font-family:Arial,sans-serif;font-size:14px;color:#111;border:1px solid #e4e4e7;border-radius:10px;border-collapse:separate;overflow:hidden">'
            . '<tr><td style="background:#0078ca;color:#ffffff;padding:10px 16px;font-weight:bold">' . $e($app['brand'] . ' ' . $app['name']) . ' · ' . $e($kind) . '</td></tr>'
            . '<tr><td style="padding:16px">' . $inner
            . '<div style="margin-top:12px;font-size:11px;color:#a1a1aa">' . $note . '</div>'
            . '</td></tr></table>'
            . '<table cellpadding="0" cellspacing="0" style="margin-top:18px;font-family:Arial,sans-serif"><tr>'
            . ($logo !== '' ? '<td valign="middle" style="padding-right:14px"><img src="' . $e($logo) . '" width="110" height="71" alt="TRC" style="display:block"></td>' : '')
            . '<td valign="middle"' . ($logo !== '' ? ' style="border-left:1px solid #71717a;padding-left:14px"' : '') . '>' . $signLines . '</td>'
            . '</tr></table>';

        return [$text . "\n$note\n\n" . implode("\n", $sign) . "\n", $html];
    }
}
