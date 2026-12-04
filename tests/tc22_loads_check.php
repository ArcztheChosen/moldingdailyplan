<?php

declare(strict_types=1);

/*
 * READ ONLY check of the TC22 LOAD rows the Dashboard reads (molding_resin.molding_movements, 2026-12-04): the material in
 * each machine (machineMaterials) and the sacks of the shift (loads, a sack loaded twice on a machine counts once).
 * Built on the real LOAD rows of 2026-12-04 Day (9AS18iA: sack 2600386 loaded twice, V; 10AS18iA: 2600388, M;
 * 11AS18iA: 2600388, M; all resin 413). Writes nothing.
 * Run: C:\xampp\php\php.exe tests\tc22_loads_check.php        Exit code 0 = pass.
 */

chdir(__DIR__ . '/..');
require 'app/bootstrap.php';

$call = function (string $name, array $shift): array {
    $m = new ReflectionMethod(ScanService::class, $name);
    $m->setAccessible(true);

    return $m->invoke(null, $shift);
};
$ids = Database::connection()->query('SELECT code, id FROM ' . ScanService::machinesTable() . " WHERE code IN ('9AS18iA', '10AS18iA', '11AS18iA')")->fetchAll(PDO::FETCH_KEY_PAIR);
$day = ['date' => '2026-12-04', 'key' => 'day'];
$loads = $call('loads', $day);
$night = $call('loads', ['date' => '2026-12-04', 'key' => 'night']);
$in = $call('machineMaterials', $day);

$checks = [
    '9AS18iA: one sack (2600386 twice = once)' => count($loads[$ids['9AS18iA']] ?? []) === 1 && ($loads[$ids['9AS18iA']][0]['no'] ?? '') === '2600386',
    '9AS18iA: 10 kg, V, resin 413'             => array_intersect_key($loads[$ids['9AS18iA']][0] ?? [], array_flip(['kg', 'type', 'resin'])) == ['kg' => 10.0, 'type' => 'V', 'resin' => 413],
    '10AS18iA: sack 2600388, M'                => ($loads[$ids['10AS18iA']][0]['no'] ?? '') === '2600388' && $loads[$ids['10AS18iA']][0]['type'] === 'M',
    '11AS18iA: same sack counts on its machine' => ($loads[$ids['11AS18iA']][0]['no'] ?? '') === '2600388',
    'night shift: none of the day loads'       => array_intersect_key($night, array_flip($ids)) === [],
    'material in 10AS18iA = 413 by Rommel'     => ($in[$ids['10AS18iA']]['id'] ?? 0) === 413 && ($in[$ids['10AS18iA']]['by'] ?? '') === 'Rommel Magnaye',
];
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
