<?php

declare(strict_types=1);

/*
 * READ ONLY check of the Masterlist Material step (2026-12-04): what a save would do in molding_resin.part_resins
 * (insert for a new part, a request for a planner's change, refused for junk, no material, or a part with two materials).
 * Nothing is written: Masterlist::link only decides. No session = a planner (a super / sub admin would get "apply").
 * Run: C:\xampp\php\php.exe tests\material_link_check.php        Exit code 0 = pass.
 */

chdir(__DIR__ . '/..');
require 'app/bootstrap.php';
$m = new ReflectionMethod(Masterlist::class, 'link'); $m->setAccessible(true);
$db = Database::connection();
$pr = str_replace('`masterlist`', '`part_resins`', ScanService::resinTable());
$one = $db->query("SELECT partcode FROM $pr GROUP BY partcode HAVING COUNT(*) = 1 LIMIT 1")->fetchColumn();
$two = $db->query("SELECT partcode FROM $pr GROUP BY partcode HAVING COUNT(DISTINCT resin_id) > 1 LIMIT 1")->fetchColumn();
$cur = MasterlistRequests::rowsOf(ScanService::normPart($one))[0]['resin'];
$other = array_values(array_diff(array_values(MasterlistRequests::options()), [$cur]))[0];
$cases = [
  'new part + material'   => ['ZZTEST999', MasterlistRequests::name($other), ['insert']],
  'new part, no material' => ['ZZTEST999', '', 'error'],
  'new part, junk'        => ['ZZTEST999', 'NOT A RESIN', 'error'],
  'same material'         => [ScanService::normPart($one), MasterlistRequests::name($cur), null],
  'empty on linked part'  => [ScanService::normPart($one), '', null],
  'change (planner)'      => [ScanService::normPart($one), MasterlistRequests::name($other), ['request']],
  'two-material part'     => [ScanService::normPart($two), MasterlistRequests::name($other), 'error'],
];
$pass = 0;
foreach ($cases as $name => [$key, $mat, $want]) {
  Masterlist::$notice = null;
  [$link, $text, $err] = $m->invoke(null, $key, $mat);
  $ok = $want === 'error' ? $err !== null : ($err === null && ($want === null ? $link === null : ($link[0] ?? null) === $want[0]));
  $pass += $ok;
  echo ($ok ? 'PASS' : 'FAIL'), "  $name: link=", json_encode($link), " text=$text", $err ? " err=$err" : '', Masterlist::$notice ? ' notice=' . Masterlist::$notice[1] : '', "\n";
}
echo "$pass/", count($cases), "\n";
