<?php

declare(strict_types=1);

/**
 * The alert email (the user, 2026-12-10): one per "Different from plan" machine, sent once. Subject "1S3B MATERIAL
 * MISMATCH (Day Shift)" (the user's own words, the one place besides the popup and its voice that says Mismatch). Finding the
 * alerts and sending every minute come next (migration 045, the Task Scheduler script).
 */
final class AlertMail
{
    /** "1S3B MATERIAL MISMATCH (Day Shift)" (the user 2026-12-10); $shiftKey = Shift::DAY or Shift::NIGHT. */
    public static function subject(string $machine, string $shiftKey): string
    {
        return strtoupper(trim($machine)) . ' MATERIAL MISMATCH (' . ($shiftKey === Shift::NIGHT ? 'Night' : 'Day') . ' Shift)';
    }

    /** The TRC logo shown in the signature: sent inside the email (cid), so it shows without loading pictures from a server. */
    public const LOGO_CID = 'trc-logo';
    public const MAIL_CID = 'mail-icon'; // the Gmail icon of the user's own signature, cut from their screenshot (2026-12-10)

    /** @return array<string,string> cid => file, for Mailer::send's $inline */
    public static function images(): array
    {
        $dir = dirname(__DIR__, 2) . '/public/assets/images/';

        return [self::LOGO_CID => $dir . 'trc-logo.png', self::MAIL_CID => $dir . 'mail-icon.png'];
    }

    /**
     * Text and HTML of one alert (no link to the app). Design B2 (the user 2026-12-10): a blue title bar, the red banner
     * with the machine, Plan vs Loaded material side by side, a details table, then the signature with the TRC logo.
     * Tables + inline styles only, so Gmail and Outlook show it alike.
     * @param array{machine:string, line:string, shift:string, shift_key:string, part_code:?string, part_name:?string, plan_material:?string,
     *              loaded_material:?string, mh:?string, it_operator?:?string, loaded_at:?string} $a
     * @return array{0:string,1:string} [text, html]
     */
    public static function body(array $a): array
    {
        $app = require __DIR__ . '/../Config/app.php';
        $sign = $app['mail_signature'] ?? [];
        $sender = (string) (env('MAIL_FROM') ?: env('MAIL_USER', ''));
        // mailto: Gmail opens its compose popup in the same page, not another tab (the user 2026-12-10: "popup nalang")
        $compose = 'mailto:' . $sender;
        $plan = $a['plan_material'] ?? '—';
        $loaded = $a['loaded_material'] ?? '—';
        $details = [
            'Part Code'   => $a['part_code'] ?? '—',
            'Part name'   => $a['part_name'] ?? '—',
            'MH'          => $a['mh'] ?? '—',
            'IT Operator' => $a['it_operator'] ?? '—',
            'Loaded at'   => $a['loaded_at'] ?? '—',
        ];

        $text = "{$a['machine']} · Material mismatch\n{$a['line']} · {$a['shift']}\n\n"
            . str_pad('Plan material', 16) . ": $plan\n" . str_pad('Loaded material', 16) . ": $loaded\n";
        foreach ($details as $label => $value) {
            $text .= str_pad($label, 16) . ": $value\n";
        }
        $text .= "\nAutomatic alert, do not reply.\n\n" . implode("\n", $sign) . "\n" . ($sender !== '' ? "$sender\n" : '');

        $e = fn (?string $s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $box = fn (string $label, string $value, string $border, string $color, string $bg) => '<td width="50%" valign="top" style="padding:0 5px">'
            . '<div style="border:1px solid ' . $border . ';background:' . $bg . ';border-radius:8px;padding:10px 12px">'
            . '<div style="font-size:11px;color:#71717a;margin-bottom:4px">' . $label . '</div>'
            . '<div style="font-size:14px;color:' . $color . ';font-weight:bold">' . $e($value) . '</div></div></td>';
        $rows = '';
        foreach ($details as $label => $value) {
            $rows .= '<tr><td width="34%" style="padding:5px 0;color:#71717a;border-bottom:1px solid #f4f4f5">' . $label . '</td>'
                . '<td style="padding:5px 0;border-bottom:1px solid #f4f4f5">' . $e($value) . '</td></tr>';
        }
        $signLines = '';
        foreach ($sign as $i => $line) {
            $signLines .= '<div style="font-size:' . ($i < 2 ? '15px' : '13px') . ';color:#111;line-height:1.35">' . $e($line) . '</div>';
        }
        if ($sender !== '') {
            $signLines .= '<div style="padding-top:4px"><a href="' . $e($compose) . '" title="Email ' . $e($sender) . '"><img src="cid:' . self::MAIL_CID . '" width="18" height="14" alt="Email" style="display:block;border:0"></a></div>';
        }

        $html = '<table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;font-family:Arial,sans-serif;font-size:14px;color:#111;border:1px solid #e4e4e7;border-radius:10px;border-collapse:separate;overflow:hidden">'
            . '<tr><td style="background:#0078ca;color:#ffffff;padding:10px 16px;font-weight:bold">' . $e($app['brand'] . ' ' . $app['name']) . ' · Alert</td></tr>'
            . '<tr><td style="padding:16px">'
            . '<table width="100%" cellpadding="0" cellspacing="0"><tr><td style="background:#fef2f2;border-radius:8px;padding:12px 14px;color:#b91c1c">'
            . '<div style="font-size:22px;font-weight:bold">' . $e($a['machine']) . ' · Material mismatch</div>'
            . '<div>' . $e($a['line'] . ' · ' . $a['shift']) . '</div></td></tr></table>'
            . '<table width="100%" cellpadding="0" cellspacing="0" style="margin:12px 0"><tr>'
            . $box('Plan material', $plan, '#e4e4e7', '#111111', '#ffffff')
            . $box('Loaded material', $loaded, '#fca5a5', '#dc2626', '#ffffff')
            . '</tr></table>'
            . '<table width="100%" cellpadding="0" cellspacing="0" style="font-size:13px">' . $rows . '</table>'
            . '<div style="margin-top:12px;font-size:11px;color:#a1a1aa">Automatic alert, do not reply.</div>'
            . '</td></tr></table>'
            // the signature, like the user's own: the logo, a gray line, the lines of mail_signature
            . '<table cellpadding="0" cellspacing="0" style="margin-top:18px;font-family:Arial,sans-serif"><tr>'
            . '<td valign="middle" style="padding-right:14px"><img src="cid:' . self::LOGO_CID . '" width="110" height="71" alt="TRC" style="display:block"></td>'
            . '<td valign="middle" style="border-left:1px solid #71717a;padding-left:14px">' . $signLines . '</td>'
            . '</tr></table>';

        return [$text, $html];
    }
}
