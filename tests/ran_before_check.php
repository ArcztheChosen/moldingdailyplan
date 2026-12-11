<?php

declare(strict_types=1);

// php tests/ran_before_check.php ["2026-12-09 night"] : "Last shift · Running · N pcs" under Mats (the user, 2026-12-11).
// Reads only. 1) Shift::previous across days, months and years. 2) For a shift, every run's ran_before on the Board and
// the Plan equals the Total Produced of the same machine + part in the shift before, and runs that did not run have none.
require __DIR__ . '/../app/bootstrap.php';

$fail = 0;
$check = function (bool $ok, string $what) use (&$fail): void {
    echo ($ok ? 'ok   ' : 'FAIL ') . $what . "\n";
    $fail += $ok ? 0 : 1;
};
$prev = fn (string $d, string $k) => implode(' ', array_values(array_intersect_key(Shift::previous(Shift::of($d, $k)), ['date' => 1, 'key' => 1])));
$check($prev('2026-12-11', 'day') === '2026-12-10 night', 'Day -> the Night of the day before');
$check($prev('2026-12-11', 'night') === '2026-12-11 day', 'Night -> the Day of the same date');
$check($prev('2026-12-01', 'day') === '2026-11-30 night', 'across a month');
$check($prev('2027-01-01', 'day') === '2026-12-31 night', 'across a year');

[$date, $key] = explode(' ', $argv[1] ?? '2026-12-09 night') + [1 => 'night'];
$shift = Shift::of($date, $key);
$before = Shift::previous($shift);

// what the shift before produced, per MACHINE + part code, read through the Board of that shift
$made = [];
foreach (ScanService::board($before) as $line) {
    foreach ($line['machines'] as $m) {
        foreach ($m['items'] as $i) {
            if ($i['produced'] && $i['code'] !== null) {
                $made[strtoupper($m['code']) . '|' . ScanService::normPart(preg_replace('/ #\d+$/', '', $i['code']))] = (int) $i['produced'];
            }
        }
    }
}
$ran = ScanService::ranBefore($date, $key);

$shown = 0;
$wrong = [];
foreach (ScanService::board($shift) as $line) {
    foreach ($line['machines'] as $m) {
        foreach ($m['items'] as $i) {
            if ($i['code'] === null) {
                continue;
            }
            $part = ScanService::normPart(preg_replace('/ #\d+$/', '', $i['code']));
            $want = $ran[strtoupper($m['code'])][$part]['pcs'] ?? null;
            $shown += $i['ran_before'] ? 1 : 0;
            if ($i['ran_before'] !== $want) {
                $wrong[] = "{$m['code']} {$i['code']}: shows " . var_export($i['ran_before'], true) . ', boxes ' . var_export($want, true);
            }
            // a part the Board of the shift before also planned: its Total Produced there is the same number
            if (isset($made[strtoupper($m['code']) . '|' . $part]) && $made[strtoupper($m['code']) . '|' . $part] !== $i['ran_before']) {
                $wrong[] = "{$m['code']} {$i['code']}: shows " . var_export($i['ran_before'], true) . ', the shift before made ' . $made[strtoupper($m['code']) . '|' . $part];
            }
        }
    }
}
echo "$shown run(s) of $date $key show Last shift (" . count($made) . " planned runs produced in {$before['date']} {$before['key']})\n";
$check($wrong === [], 'Board: every Last shift equals the boxes of the shift before' . ($wrong ? ': ' . implode('; ', array_slice($wrong, 0, 3)) : ''));

$planWrong = 0;
$planShown = 0;
foreach (PlannerService::day($date, $key)['lines'] as $line) {
    foreach ($line['machines'] as $m) {
        foreach ($m['items'] as $i) {
            if ($i['part_code'] === null) {
                continue;
            }
            $want = $ran[strtoupper($m['code'])][ScanService::normPart((string) $i['part_code'])]['pcs'] ?? null;
            $planShown += $i['ran_before'] ? 1 : 0;
            $planWrong += $i['ran_before'] === $want ? 0 : 1;
        }
    }
}
$check($planWrong === 0 && $planShown === $shown, "Plan page: the same numbers ($planShown shown, the Board $shown)");
$check($shown > 0 || $made === [], 'something shows when the shift before produced');

// "Planned · did not run" (the user, 2026-12-11): in the plan of the shift before, no box. Read from the plan of that shift.
$plannedThen = [];
foreach (ScanService::plan($before['date'], $before['key'], false) as $id => $items) {
    foreach ($items as $i) {
        if ($i['part_code'] !== null) {
            $plannedThen[(int) $id][ScanService::normPart((string) $i['part_code'])] = true;
        }
    }
}
$ids = [];
foreach (Database::connection()->query('SELECT id, code FROM ' . ScanService::machinesTable()) as $r) {
    $ids[strtoupper((string) $r['code'])] = (int) $r['id'];
}
$notRun = 0;
$bad = [];
foreach (ScanService::board($shift) as $line) {
    foreach ($line['machines'] as $m) {
        foreach ($m['items'] as $i) {
            if ($i['code'] === null) {
                continue;
            }
            $part = ScanService::normPart(preg_replace('/ #\d+$/', '', $i['code']));
            $want = isset($plannedThen[$ids[strtoupper($m['code'])] ?? 0][$part]);
            if ($i['planned_before'] !== $want) {
                $bad[] = "{$m['code']} {$i['code']}";
            }
            $notRun += $i['planned_before'] && !$i['ran_before'] ? 1 : 0;
        }
    }
}
echo "$notRun run(s) show Planned · did not run\n";
$check($bad === [], 'Board: planned_before is true exactly for the parts planned on that machine the shift before' . ($bad ? ': ' . implode(', ', array_slice($bad, 0, 3)) : ''));
$planNotRun = 0;
foreach (PlannerService::day($date, $key)['lines'] as $line) {
    foreach ($line['machines'] as $m) {
        foreach ($m['items'] as $i) {
            $planNotRun += $i['planned_before'] && !$i['ran_before'] ? 1 : 0;
        }
    }
}
$check($planNotRun === $notRun, "Plan page: the same ($planNotRun)");

echo $fail === 0 ? "\nALL OK\n" : "\n$fail FAILED\n";
exit($fail === 0 ? 0 : 1);
