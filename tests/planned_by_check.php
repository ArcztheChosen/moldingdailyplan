<?php

declare(strict_types=1);

/*
 * READ ONLY check of the PLANNED BY table (option B, the user 2026-12-04: horizontal, a gray row of LINE 1..4, the names
 * under each on one line "A / B / C", then LINE 5..). Reads today's Day sheet, puts 0, 1 and 3 names on its first lines,
 * and checks the Sheet preview and the .xlsx.
 * Run: C:\xampp\php\php.exe tests\planned_by_check.php        Exit code 0 = pass.
 */

chdir(__DIR__ . '/..');
require 'app/bootstrap.php';

$sheet = PlannerService::printSheet(Shift::current()['date'], 'day');
if (count($sheet['lines']) < 5) {
    fwrite(STDERR, "needs 5 lines\n");
    exit(1);
}
$sheet['lines'][0]['editors'] = [];
$sheet['lines'][1]['editors'] = ['Juan Dela Cruz'];
$sheet['lines'][2]['editors'] = ['Maria Santos', 'Juan Dela Cruz', 'Ana Reyes'];

$html = PlanExcel::html($sheet);
$xlsx = PlanExcel::build($sheet);
$row = fn (string $text) => preg_match('/<tr[^>]*>(?:(?!<\/tr>).)*>' . preg_quote($text, '/') . '<\/td>(?:(?!<\/tr>).)*<\/tr>/s', $html, $m) ? $m[0] : '';
$labels = $row('LINE 1');
$checks = [
    'header'                    => str_contains($html, '>PLANNED BY<'),
    'LINE 1..4 in one row'      => $labels !== '' && str_contains($labels, '>LINE 4<') && !str_contains($labels, '>LINE 5<'),
    'LINE 5 in the next group'  => $row('LINE 5') !== '' && $row('LINE 5') !== $labels,
    'dash when none'            => str_contains($html, '>—<'),
    'one name'                  => str_contains($html, '>Juan Dela Cruz<'),
    'three names, one line'     => str_contains($html, '>Maria Santos / Juan Dela Cruz / Ana Reyes<'),
    'LINE 1 centered'           => preg_match('/<td class="(s\d+)">LINE 1</', $html, $c) === 1 && preg_match('/\.' . $c[1] . '\{[^}]*text-align:center/', $html) === 1, // the user 2026-12-04: "Pa Center" (was top-left)
    'xlsx made'                 => str_starts_with($xlsx, "PK"),
];
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
