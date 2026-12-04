<?php

declare(strict_types=1);

/*
 * READ ONLY material test (the user, 2026-11-27: "test if tatama na lahat"). Writes nothing, scans nothing.
 * Run: C:\xampp\php\php.exe tests\material_check.php        (add --list to print every problem row)
 *
 * A sack passes when the number on its QR is one of the resin ids the run accepts (ScanService::resolveResin:
 * part_resins by part code; the material name only for a part not in it). This checks:
 *   1. part_resins: every resin_id exists in the resin master
 *   2. every part in the part list: does it get at least one material ID?
 *   3. every past scan with a part code: same result today as when it was scanned? (a sack that was wrong may stay wrong)
 *   4. parts whose part_resins id differs from the id their material NAME finds: part_resins wins (look-alike ids are
 *      different materials, the user 2026-11-27), so a sack with the name's id is Different from plan. For review.
 * Exit code 0 = no failure in 1 and 3, 1 = failures.
 */

chdir(__DIR__ . '/..');
require 'app/bootstrap.php';

$list = in_array('--list', $argv, true);
$db = Database::connection();
$look = ScanService::resinLookups();
$names = $look['byId'];
$fail = 0;
$say = fn (string $s) => print($s . "\n");
$show = function (array $rows, int $max = 10) use ($list, $say): void {
    foreach ($list ? $rows : array_slice($rows, 0, $max) as $r) $say('     ' . $r);
    if (!$list && count($rows) > $max) $say('     … ' . (count($rows) - $max) . ' more (run with --list)');
};

$say('Resin master: ' . ScanService::resinTable() . ' (' . count($names) . ' materials), part_resins: ' . count($look['byPart']) . ' part codes');

// 1. part_resins ids exist in the master
$bad = [];
foreach ($look['byPart'] as $code => $ids) foreach ($ids as $id) if (!isset($names[$id])) $bad[] = "$code -> $id (not in the master)";
$say(sprintf("\n1. part_resins ids in the master: %s", $bad === [] ? 'OK' : count($bad) . ' FAIL'));
$show($bad);
$fail += count($bad);

// 2. every part gets a material ID
$parts = $db->query('SELECT id, partcode, partname, material FROM ' . ScanService::partsTable())->fetchAll();
$none = [];
$byPartOnly = $byNameOnly = $both = 0;
foreach ($parts as $p) {
    $a = $look['byPart'][ScanService::normPart((string) $p['partcode'])] ?? [];
    $b = ScanService::resolveResin($p['material'], $look);
    if ($a === [] && $b === []) $none[] = trim("{$p['partcode']} {$p['partname']} | material: {$p['material']}");
    elseif ($a !== [] && $b !== []) $both++;
    elseif ($a !== []) $byPartOnly++;
    else $byNameOnly++;
}
$say(sprintf("\n2. Parts with a material ID: %d of %d (in part_resins %d, by name only %d); NO material ID: %d",
    count($parts) - count($none), count($parts), $both + $byPartOnly, $byNameOnly, count($none)));
$say('   (a run of a part with no material ID shows every sack as Different from plan)');
$show($none);

// 3. past scans: same result today?
$scans = $db->query("SELECT s.id, s.material_id, s.result, s.part_code, s.date_scanned, m.code AS machine
    FROM scan_logs s JOIN " . ScanService::machinesTable() . " m ON m.id = s.machine_id
    WHERE s.material_id IS NOT NULL AND s.part_code IS NOT NULL AND s.result IN ('ok', 'wrong')")->fetchAll();
$material = [];
foreach ($parts as $p) $material[ScanService::normPart((string) $p['partcode'])] ??= $p['material'];
$now = ['ok' => 0, 'wrong' => 0];
$changed = [];
foreach ($scans as $s) {
    $key = ScanService::normPart((string) $s['part_code']);
    $pass = in_array((int) $s['material_id'], ScanService::resolveResin($material[$key] ?? null, $look, (string) $s['part_code']), true);
    $now[$pass ? 'ok' : 'wrong']++;
    if (($s['result'] === 'ok') !== $pass) {
        $changed[] = "scan {$s['id']} {$s['date_scanned']} {$s['machine']} part {$s['part_code']} sack {$s['material_id']} "
            . ($names[(int) $s['material_id']] ?? '?') . ": was {$s['result']}, now " . ($pass ? 'ok' : 'wrong');
    }
}
$say(sprintf("\n3. Past scans with a part code: %d (Same as plan today %d, Different %d); result changed since scanned: %d",
    count($scans), $now['ok'], $now['wrong'], count($changed)));
$show($changed);
$fail += count($changed); // a changed result is the failure; a wrong sack staying wrong is right

// 4. part_resins and the material NAME point to different ids: part_resins wins, so a sack with the name's id fails
$conflict = [];
foreach ($parts as $p) {
    $a = $look['byPart'][ScanService::normPart((string) $p['partcode'])] ?? [];
    $b = ScanService::resolveResin($p['material'], $look);
    if ($a !== [] && $b !== [] && array_intersect($a, $b) === []) {
        $conflict[implode(',', $b) . ' ' . $names[$b[0]] . '  ->  ' . implode(',', $a) . ' ' . $names[$a[0]]][] = $p['partcode'];
    }
}
uasort($conflict, fn ($x, $y) => count($y) <=> count($x));
$say(sprintf("\n4. Parts whose material NAME finds another id than part_resins: %d (part_resins wins; for review)",
    array_sum(array_map('count', $conflict))));
$show(array_map(fn ($k, $c) => sprintf('%3d parts  name %s, e.g. %s', count($c), $k, implode(', ', array_slice($c, 0, 3))), array_keys($conflict), $conflict), 15);

$say("\n" . ($fail === 0 ? 'PASS' : "FAIL ($fail)"));
exit($fail === 0 ? 0 : 1);
