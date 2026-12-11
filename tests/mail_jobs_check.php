<?php

declare(strict_types=1);

// Checks the automatic emails WITHOUT sending or writing (the user, 2026-12-10: "need natin ng test"):
//   php tests/mail_jobs_check.php "2026-12-09 day"
// the Different from plan jobs of that shift (each with one key, every field filled), the sent-once rule, and a dry run.
require __DIR__ . '/../app/bootstrap.php';

[$date, $key] = explode(' ', $argv[1] ?? '2026-12-09 day') + [1 => 'day'];
$shift = Shift::of($date, $key);
$fail = 0;
$check = function (bool $ok, string $what) use (&$fail): void {
    echo ($ok ? 'ok   ' : 'FAIL ') . $what . "\n";
    $fail += $ok ? 0 : 1;
};

$jobs = MailJobs::alerts($shift);
echo count($jobs) . " Different from plan alert(s) in $date $key\n";
$keys = array_column($jobs, 'key');
$check(count($keys) === count(array_unique($keys)), 'every alert has its own key (sent once)');
foreach ($jobs as $j) {
    $d = $j['data'];
    $check($d['machine'] !== '' && $d['line'] !== '' && $d['plan_material'] !== null && $d['loaded_material'] !== null,
        "{$d['machine']} ({$d['line']}): plan " . $d['plan_material'] . ' vs loaded ' . $d['loaded_material'] . ' · ' . $j['key']);
    $check($d['plan_material'] !== $d['loaded_material'] || $d['part_code'] !== null, "{$d['machine']}: something differs");
}
$check(str_ends_with(AlertMail::subject('1S3B', Shift::NIGHT), 'MATERIAL MISMATCH (Night Shift)'), 'subject: "1S3B MATERIAL MISMATCH (Night Shift)"');
$check(AlertMail::planSubject(Shift::of('2026-12-11', 'day')) === 'PLAN DAY SHIFT DEC 11', 'plan subject: "PLAN DAY SHIFT DEC 11"');
$xlsx = PlanExcel::build(['issued_by' => 'System'] + PlannerController::sheetData($shift));
$check(str_starts_with($xlsx, "PK\x03\x04"), 'the plan Excel builds (' . strlen($xlsx) . ' bytes)');
$check(AlertMail::loadedSubject(Shift::of('2026-12-11', 'day')) === 'LOADED MATERIAL (Day Shift) DEC 11', 'loaded subject: "LOADED MATERIAL (Day Shift) DEC 11"');
$rows = StockController::loadedRows($shift);
$check(count($rows) === count(StockService::loads($shift)), 'the Loaded rows of the shift: ' . count($rows));
$check(str_starts_with(StockController::loadedFile($rows), "PK\x03\x04"), 'the Loaded Excel builds');

// sent once: remember the first alert as sent (only when storage/mail-sent.json is not there yet, and removed after),
// then the dry run must skip it and still list the others
if ($jobs !== [] && !is_file(MailJobs::file())) {
    (new ReflectionMethod(MailJobs::class, 'remember'))->invoke(null, $jobs[0]['key'], true);
    $lines = MailJobs::run(['shift' => $shift, 'dry' => true]);
    unlink(MailJobs::file());
    $first = AlertMail::subject($jobs[0]['data']['machine'], $shift['key']);
    $check((bool) array_filter($lines, fn ($l) => str_starts_with($l, "SKIP alert \"$first\": sent already")), "sent once: $first is skipped the next minute");
    $check(count(array_filter($lines, fn ($l) => str_starts_with($l, 'WOULD SEND alert'))) === count($jobs) - 1, 'the other alerts would still go');
}
echo "\nDry run (nothing sent, nothing written):\n";
foreach (MailJobs::run(['shift' => $shift, 'dry' => true]) as $line) {
    echo "  $line\n";
}
echo $fail === 0 ? "\nALL OK\n" : "\n$fail FAILED\n";
exit($fail === 0 ? 0 : 1);
