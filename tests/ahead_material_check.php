<?php
// php tests/ahead_material_check.php : a waiting run holding another material is not "Different from plan"; the run now is. No database.
require __DIR__ . '/../app/Services/PlannerService.php';
require __DIR__ . '/../app/Services/ScanService.php';

$runScan = new ReflectionMethod(ScanService::class, 'runScan');
$runScan->setAccessible(true);
$planned = [['run' => 2, 'ids' => [215], 'part_code' => '1881394-00', 'mold' => '2']];
$scan = ['id' => 9, 'name' => 'ABS', 'part' => '1881394-00', 'mold' => '2', 'run' => 2, 'part_wrong' => false, 'unchecked' => false];
$why = fn (array $s) => $runScan->invoke(null, $s, $planned, [['id' => 2, 'part_code' => '1881394-00', 'part_name' => 'GEAR', 'mold' => '2']], [])['why'];

$checks = ['run now: different material is marked' => $why($scan) === 'wrong', 'waiting run: not marked' => $why($scan + ['ahead' => true]) === null];
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
