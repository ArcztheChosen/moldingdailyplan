<?php

declare(strict_types=1);

/** Copy all: which runs the shift already has (skipped), and the shifts it may copy from. No database. Run: php tests/copy_day_check.php */
require __DIR__ . '/../app/Core/Shift.php';
require __DIR__ . '/../app/Controllers/PlannerController.php';
require __DIR__ . '/../app/Services/ScanService.php';
require __DIR__ . '/../app/Services/PlannerService.php';

function check(bool $ok, string $what): void
{
    if (!$ok) {
        fwrite(STDERR, "FAIL: $what\n");
        exit(1);
    }
}

$run = fn (?string $code, ?string $mold, string $status = 'running') => ['part_code' => $code, 'mold' => $mold, 'status' => $status];
$there = fn (array $from, array $to) => array_column(PlannerService::markThere($from, $to), 'there');

check($there([$run('1717901-01', '6')], []) === [false], 'an empty Night gets every run');
check($there([$run('1717901-01', '#6')], [$run('171790101', '6')]) === [true], 'same part + mold (dash and # ignored) is skipped');
check($there([$run('1717901-01', '6')], [$run('1717901-01', '5')]) === [false], 'another mold is copied');
check($there([$run('A1', '1'), $run('A1', '1')], [$run('A1', '1')]) === [true, false], 'a part planned twice: one still to copy');
check($there([$run(null, null, 'no_production')], [$run(null, null, 'no_production')]) === [true], 'a status-only run already there');
// the Copy all menu: the 2 shifts before, newest first (option A, 2026-12-08)
check(array_keys(PlannerController::copySources(Shift::of('2026-12-11', 'night'))) === ['2026-12-11 day', '2026-12-10 night'], 'Night: its Day, then the night before');
check(array_keys(PlannerController::copySources(Shift::of('2026-12-01', 'day'))) === ['2026-11-30 night', '2026-11-30 day'], 'Day: the night before, then that Day (across a month)');
// "Copy from any date" (Settings -> General, 2026-12-14): off = only the 2 shifts before; on = any earlier shift, never this one or later
$to = Shift::of('2026-12-14', 'day');
$pick = fn (string $date, string $key, bool $on = true) => PlannerController::copyFrom($to, ['from' => 'pick', 'from_date' => $date, 'from_shift' => $key], $on);
check($pick('2026-12-11', 'day') === Shift::of('2026-12-11', 'day'), 'on: Friday on a Monday');
check($pick('2026-12-11', 'day', false) === null, 'off: no picked date');
check($pick('2026-12-14', 'day') === null && $pick('2026-12-14', 'night') === null, 'never the same shift or a later one');
check($pick('rubbish', 'day') === null && $pick('2026-12-11', 'x') === null && PlannerController::copyFrom($to, ['from' => 'pick', 'from_date' => ['x']], true) === null, 'a broken date or shift');
check(PlannerController::copyFrom($to, ['from' => '2026-12-13 night'], false) === Shift::of('2026-12-13', 'night') && PlannerController::copyFrom($to, ['from' => '2026-12-11 day'], true) === null, 'the menu rows stay the 2 shifts before');
echo "OK\n";
