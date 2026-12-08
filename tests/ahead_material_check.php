<?php
// php tests/ahead_material_check.php : the run with the machine's material is the run now (2026-12-09); a waiting run holding
// another material is not "Different from plan", the run now is. No database.
require __DIR__ . '/../app/Services/PlannerService.php';
require __DIR__ . '/../app/Services/ScanService.php';

$runScan = new ReflectionMethod(ScanService::class, 'runScan');
$runScan->setAccessible(true);
$planned = [['run' => 2, 'ids' => [215], 'part_code' => '1881394-00', 'mold' => '2']];
$scan = ['id' => 9, 'name' => 'ABS', 'part' => '1881394-00', 'mold' => '2', 'run' => 2, 'part_wrong' => false, 'unchecked' => false];
$why = fn (array $s) => $runScan->invoke(null, $s, $planned, [['id' => 2, 'part_code' => '1881394-00', 'part_name' => 'GEAR', 'mold' => '2']], [])['why'];

// 2AS15iA: Run 1 ABS (id 9), Run 2 POM (id 215)
$runNow = new ReflectionMethod(ScanService::class, 'runNow');
$runNow->setAccessible(true);
$runs = [['run' => 1, 'ids' => [9], 'part_code' => '1719705-01'], ['run' => 2, 'ids' => [215], 'part_code' => '1932035-00']];
$now = fn (array $boxes, ?int $material) => $runNow->invoke(null, $runs, $boxes, $material)['run'];
$box1 = ['171970501' => ['pcs' => 10]];

$checks = [
    'run now: different material is marked' => $why($scan) === 'wrong',
    'waiting run: not marked' => $why($scan + ['ahead' => true]) === null,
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
