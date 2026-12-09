<?php
// php tests/run_now_check.php : the run with the machine's material is the run now (2026-12-09). No database.
require __DIR__ . '/../app/Services/PlannerService.php';
require __DIR__ . '/../app/Services/ScanService.php';

// 2AS15iA: Run 1 ABS (id 9), Run 2 POM (id 215)
$runNow = new ReflectionMethod(ScanService::class, 'runNow');
$runNow->setAccessible(true);
$runs = [['run' => 1, 'ids' => [9], 'part_code' => '1719705-01'], ['run' => 2, 'ids' => [215], 'part_code' => '1932035-00']];
$now = fn (array $boxes, ?int $material) => $runNow->invoke(null, $runs, $boxes, $material)['run'];
$box1 = ['171970501' => ['pcs' => 10]];

$checks = [
    'POM loaded, no box: Run 2 runs' => $now([], 215) === 2,
    'ABS loaded, no box: Run 1 runs' => $now([], 9) === 1,
    'Run 1 boxes + POM loaded: Run 2 runs' => $now($box1, 215) === 2,
    'no material: the first run' => $now([], null) === 1,
    'another material: the run with boxes' => $now($box1, 77) === 1,
];
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
