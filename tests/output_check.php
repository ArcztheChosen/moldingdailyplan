<?php
// php tests/output_check.php : Output per line, DS / NS totals and OR = output ÷ (12 h × 3600 ÷ CT × cavity). No database.
require __DIR__ . '/../app/Core/Shift.php';
require __DIR__ . '/../app/Services/ScanService.php';
require __DIR__ . '/../app/Services/OutputPerLine.php';

$run = fn (string $shift, string $machine, string $code) => ['shift' => $shift, 'machine' => $machine, 'part_code' => $code, 'part_name' => 'P', 'mold' => '#3', 'target' => '5 000 / CONT'];
$box = fn (string $shift, string $machine, string $code, int $pcs, $ct = 36, $cav = 4) => ['shift' => $shift, 'machine' => $machine, 'part_code' => $code, 'part_name' => 'P', 'pcs' => $pcs, 'ct' => $ct, 'cavity' => $cav];

// CT 36 s × 4 cavities = 400 pcs an hour = 4 800 a shift
$t = OutputPerLine::build(
    [$run('day', 'M1', '1836856-01 #3'), $run('night', 'M1', '1836856-01 #3'), $run('day', 'M2', '111')],
    [$box('day', 'm1', '183685601', 2400), $box('night', 'M1', '183685601', 4800), $box('day', 'M3', '999', 100, '', '')]
);
[$a, $b, $c] = $t['rows'];
$checks = [
    'DS and NS in one row, code without dash matches' => $a['day'] === 2400 && $a['night'] === 4800 && $a['total'] === 7200 && $a['mold'] === '#3',
    'plan per day = two shifts' => $a['per_day'] === 9600 && $a['hours'] == 24,
    'OR: DS 50 %, NS 100 %, day 75 %' => $a['or_day'] === 0.5 && $a['or_night'] === 1.0 && $a['or'] === 0.75,
    'no box yet: no cycle time, no OR' => $b['total'] === 0 && $b['per_day'] === null && $b['or'] === null,
    'a box not in the plan is shown and flagged' => !$c['planned'] && $c['total'] === 100 && $c['or'] === null,
    'total OR only over rows with a plan per day' => $t['total']['total'] === 7300 && $t['total']['per_day'] === 9600 && $t['total']['or'] === 0.75,
];
date_default_timezone_set('Asia/Manila');
$live = OutputPerLine::build([$run('day', 'M1', '111'), $run('night', 'M1', '111')], [$box('day', 'M1', '111', 1200)], OutputPerLine::shiftHours('2026-12-16', strtotime('2026-12-16 13:00')))['rows'][0];
$checks += [
    'running Day shift counts the hours passed' => $live['hours'] == 6 && $live['per_day'] === 2400 && $live['or_day'] == 0.5 && $live['or'] == 0.5,
    'Night not started: no NS OR' => $live['or_night'] === null,
];
$log = fn (string $shift, array $more) => ['shift' => $shift, 'machine' => 'M1', 'part_code' => '111', 'part_name' => 'P'] + $more;
$l = OutputPerLine::build([$run('day', 'M1', '111')], [], null, [
    'ng' => [$log('day', ['type' => 'TECHNICAL NG', 'qty' => 5]), $log('day', ['type' => 'PROD. NG', 'qty' => 2]), $log('day', ['type' => 'BROKEN', 'qty' => 3])],
    'down' => [$log('day', ['reason' => 'MOLD CLEANING DUE TO FLASH', 'mins' => 30]), $log('day', ['reason' => 'something new', 'mins' => 60])],
]);
$r = $l['rows'][0];
$value = function (string ...$path) use ($r) {
    foreach (OutputPerLine::columns() as $c) {
        if ($c['h'] === $path) {
            return OutputPerLine::value($c, $r);
        }
    }
};
$checks += [
    'NG by type, the rest is Process NG' => $value('', 'DS', 'TECH N.G') === 5 && $value('', 'DS', 'PROCESS N.G') === 5,
    'downtime in its Excel column, the unknown one still in the total' => $value('Mold cleaning / mold maintenance') === 0.5 && $l['total']['downtime'] === 1.5,
    'TOTAL row: the operator ACTUAL is the line OR' => OutputPerLine::totalValue(array_slice(OutputPerLine::columns(), -1)[0], [], 0.5) === 50.0,
    'a target without CONT stays whole in TARGET PLAN' => (function () {
        $row = OutputPerLine::build([['shift' => 'day', 'machine' => 'M9', 'part_code' => '9', 'part_name' => 'X', 'mold' => '', 'target' => '10 000 / 30 000']], [])['rows'][0];

        return $row['target_plan'] === '10 000 / 30 000' && $row['target_dsns'] === '';
    })(),
    'TARGET PLAN and CONT. split from the target' => $value('TARGET PLAN') === '5 000' && $value('TARGET PLAN (DS/NS)') === 'CONT.',
];
$checks['only a D.S. CONVERSION plan run is marked (green)'] = (function () {
    $run = ['shift' => 'day', 'part_name' => 'A', 'mold' => '', 'target' => ''];
    $rows = OutputPerLine::build([
        ['machine' => 'M1', 'part_code' => '1', 'status' => 'ds_conversion'] + $run,
        ['machine' => 'M2', 'part_code' => '2', 'status' => 'ns_conversion'] + $run,
    ], [])['rows'];

    return !empty($rows[0]['ds_conv']) && empty($rows[1]['ds_conv']);
})();
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
