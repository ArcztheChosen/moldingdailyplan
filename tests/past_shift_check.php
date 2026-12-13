<?php
// php tests/past_shift_check.php : an ended shift of the Plan is read only, today's Day shift too once the Night runs (2026-12-14). No database.
require __DIR__ . '/../app/Core/Shift.php';
require __DIR__ . '/../app/Controllers/PlannerController.php';

$locked = fn (string $date, string $key, string $at) => PlannerController::readOnly(Shift::of($date, $key), Shift::current(strtotime($at)));

$checks = [
    'Day 18:59: today\'s Day is open' => !$locked('2026-12-14', 'day', '2026-12-14 18:59'),
    'Day: tonight\'s Night is open' => !$locked('2026-12-14', 'night', '2026-12-14 10:00'),
    'Night 19:00: today\'s Day is locked' => $locked('2026-12-14', 'day', '2026-12-14 19:00'),
    'Night: itself and tomorrow\'s Day are open' => !$locked('2026-12-14', 'night', '2026-12-14 20:00') && !$locked('2026-12-15', 'day', '2026-12-14 20:00'),
    '02:00: last night\'s Night is open, its Day is locked' => !$locked('2026-12-14', 'night', '2026-12-15 02:00') && $locked('2026-12-14', 'day', '2026-12-15 02:00'),
    '07:00: last night\'s Night is locked' => $locked('2026-12-14', 'night', '2026-12-15 07:00'),
    'an earlier date is locked' => $locked('2026-12-11', 'night', '2026-12-14 10:00'),
    '15 days ahead is open' => !$locked('2026-12-29', 'day', '2026-12-14 10:00'),
];
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
