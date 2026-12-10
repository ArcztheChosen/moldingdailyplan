<?php

declare(strict_types=1);

// Sends one test email (the user, 2026-12-10). Needs the MAIL_* keys in .env.
//   php tests/mail_check.php someone@example.com              a plain test
//   php tests/mail_check.php someone@example.com --sample 1S3B a SAMPLE alert email ("1S3B MATERIAL MISMATCH (Day Shift)"), made-up data
require __DIR__ . '/../app/bootstrap.php';

$to = $argv[1] ?? '';
if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "Usage: php tests/mail_check.php someone@example.com [--sample MACHINE]\n");
    exit(2);
}
if ($missing = Mailer::missing()) {
    echo 'NOT SET UP: fill ' . implode(', ', $missing) . " in .env (see .env.example).\n";
    exit(1);
}
$app = require __DIR__ . '/../app/Config/app.php';
$when = date('M j, Y H:i');
$sample = ($argv[2] ?? '') === '--sample' ? ($argv[3] ?? '1S3B') : null;
if ($sample !== null) {
    $shift = Shift::current();
    $subject = AlertMail::subject($sample, $shift['key']);
    [$text, $html] = AlertMail::body([
        'machine' => strtoupper($sample), 'line' => 'Line 1', 'shift_key' => $shift['key'], 'shift' => ucfirst($shift['key']) . ' shift · ' . date('M j', strtotime($shift['date'])),
        'part_code' => 'SAMPLE-00 #1', 'part_name' => 'SAMPLE PART', 'plan_material' => 'PP SUPOL HT940H 1001 NATURAL',
        'loaded_material' => 'PS HI STYRON 438 NATURAL', 'mh' => 'Sample MH', 'it_operator' => 'Sample IT Operator', 'loaded_at' => $when,
    ]);
    $text = "SAMPLE ONLY: made-up data to see the look.\n\n" . $text;
    $html = '<p style="font-family:Arial,sans-serif;color:#b45309"><b>SAMPLE ONLY</b>: made-up data to see the look.</p>' . $html;
} else {
    $subject = 'Test email · ' . $app['name'];
    $text = "This is a test email from {$app['name']} ($when).\nThe alert emails will come from this address.";
    $html = '<p>This is a test email from <b>' . htmlspecialchars($app['name']) . "</b> ($when).</p><p>The alert emails will come from this address.</p>";
}
try {
    Mailer::send([$to], $subject, $text, $html, $sample !== null ? AlertMail::images() : []);
    echo "SENT \"$subject\" to $to\n";
} catch (RuntimeException $e) {
    echo 'FAILED: ' . $e->getMessage() . "\n";
    exit(1);
}
