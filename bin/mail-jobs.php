<?php

declare(strict_types=1);

// The automatic emails (alerts + the shift's plan Excel + the Loaded Excel), run EVERY MINUTE by Windows Task Scheduler (the
// user, 2026-12-10; see docs/DEPLOY.md). Open pages also run them through GET /mail/tick (2026-12-11), so the emails go out
// without the task while a page (the TV board) is open. Each email goes out once (storage/mail-sent.json).
//   php bin/mail-jobs.php                                  the real run (the running shift)
//   php bin/mail-jobs.php --dry-run                        only lists what it would send; sends and writes nothing
//   php bin/mail-jobs.php --shift="2026-12-09 day"         another shift (with --dry-run or --to)
//   php bin/mail-jobs.php --to=you@example.com             a TEST: every email of the shift to this address only, nothing remembered
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';

$opt = getopt('', ['dry-run', 'shift:', 'to:']);
$run = ['dry' => isset($opt['dry-run'])];
if (isset($opt['shift'])) {
    if (!preg_match('/^(\d{4}-\d{2}-\d{2}) (day|night)$/', (string) $opt['shift'], $m) || !strtotime($m[1])) {
        fwrite(STDERR, "--shift is like \"2026-12-09 day\"\n");
        exit(2);
    }
    if (!$run['dry'] && !isset($opt['to'])) {
        fwrite(STDERR, "--shift only with --dry-run or --to (a past shift is never sent to the receivers)\n");
        exit(2);
    }
    $run['shift'] = Shift::of($m[1], $m[2]);
}
if (isset($opt['to'])) {
    if (filter_var($opt['to'], FILTER_VALIDATE_EMAIL) === false) {
        fwrite(STDERR, "--to is one email address\n");
        exit(2);
    }
    $run['to'] = (string) $opt['to'];
}

// one run at a time: a slow send must not overlap the next minute's run
$lock = MailJobs::lock(); // shared with GET /mail/tick (the open pages)
if ($lock === null) {
    echo date('Y-m-d H:i') . " busy: the last run is still going\n";
    exit(0);
}
$quiet = !$run['dry'] && !isset($run['to']); // the every-minute run logs only what matters, or the log grows by a line a minute
foreach (MailJobs::run($run) as $line) {
    if (!$quiet || preg_match('/^(SENT|FAILED|NOT SET UP|Run )/', $line)) {
        echo date('Y-m-d H:i') . " $line\n";
    }
}
