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

    /**
     * Text and HTML of one alert (no link to the app).
     * @param array{machine:string, line:string, shift:string, shift_key:string, part_code:?string, part_name:?string, plan_material:?string,
     *              loaded_material:?string, mh:?string, loaded_at:?string} $a
     * @return array{0:string,1:string} [text, html]
     */
    public static function body(array $a): array
    {
        $rows = [
            'Machine'         => $a['machine'] . ' · ' . $a['line'],
            'Shift'           => $a['shift'],
            'Part Code'       => trim(($a['part_code'] ?? '—') . ($a['part_name'] ? ' · ' . $a['part_name'] : '')),
            'Plan material'   => $a['plan_material'] ?? '—',
            'Loaded material' => $a['loaded_material'] ?? '—',
            'MH'              => $a['mh'] ?? '—',
            'Loaded at'       => $a['loaded_at'] ?? '—',
        ];
        $text = "The material loaded on {$a['machine']} is different from the plan.\n\n";
        foreach ($rows as $label => $value) {
            $text .= str_pad($label, 16) . ": $value\n";
        }

        // Design B (the user 2026-12-10): red banner with the machine, plan and loaded material side by side, who and when,
        // a footer. Tables + inline styles only, so Gmail and Outlook show it the same; no link (the user: "tanggalin mo na ng see it").
        $e = fn (?string $s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $app = (require __DIR__ . '/../Config/app.php');
        $part = $e($rows['Part Code']);
        $box = fn (string $label, string $value, string $border, string $color) => '<td width="50%" valign="top" style="padding:0 5px">'
            . '<div style="border:1px solid ' . $border . ';border-radius:8px;padding:10px 12px">'
            . '<div style="font-size:11px;color:#71717a;margin-bottom:4px">' . $label . '</div>'
            . '<div style="font-size:14px;color:' . $color . ';font-weight:bold">' . $e($value) . '</div></div></td>';
        $by = trim(($a['mh'] ? 'Loaded by ' . $a['mh'] : '') . ($a['loaded_at'] ? ($a['mh'] ? ' · ' : 'Loaded ') . $a['loaded_at'] : ''));
        $html = '<table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;font-family:Arial,sans-serif;font-size:14px;color:#111">'
            . '<tr><td style="background:#fef2f2;border-radius:8px;padding:12px 14px;color:#b91c1c">'
            . '<div style="font-size:22px;font-weight:bold">' . $e($a['machine']) . '</div>'
            . '<div>Material mismatch · ' . $e($a['line']) . ' · ' . $e($a['shift']) . '</div></td></tr>'
            . '<tr><td style="padding:12px 0 8px">' . $part . '</td></tr>'
            . '<tr><td><table width="100%" cellpadding="0" cellspacing="0" style="margin:0 -5px"><tr>'
            . $box('Plan material', $rows['Plan material'], '#e4e4e7', '#111')
            . $box('Loaded material', $rows['Loaded material'], '#fca5a5', '#dc2626')
            . '</tr></table></td></tr>'
            . ($by !== '' ? '<tr><td style="padding:12px 0 0;font-size:12px;color:#71717a">' . $e($by) . '</td></tr>' : '')
            . '<tr><td style="padding:12px 0 0;margin-top:12px;border-top:1px solid #e4e4e7;font-size:11px;color:#a1a1aa">'
            . '<div style="padding-top:8px">' . $e($app['name']) . ' · ' . $e($app['brand'] ?? 'TRC INC') . ' · automatic alert, do not reply</div></td></tr>'
            . '</table>';
        return [$text, $html];
    }
}
