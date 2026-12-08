<?php

declare(strict_types=1);

/*
 * READ ONLY check of the PLANNED BY boxes (option D, the user 2026-12-08: the gray title beside line 1, then a big line
 * number and its names, 4 in a row). Reads today's Day sheet, puts 0, 1 and 3 names on its first lines, and checks the
 * Sheet preview and the .xlsx.
 * Run: C:
mpp\php\php.exe tests\planned_by_check.php        Exit code 0 = pass.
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
$sheet['lines'][3]['editors'] = ['Daniela Louise D. De Guzman', 'Maria Elizabeth G. Roldan'];

$html = PlanExcel::html($sheet);
$xlsx = PlanExcel::build($sheet);
preg_match_all('/<span class="xl-box" style="left:(\d+)px;top:(\d+)px[^"]*">((?:<span>[^<]*<\/span>)+)<\/span>/', $html, $m, PREG_SET_ORDER);
$boxes = array_map(fn (array $b) => [(int) $b[1], (int) $b[2], strip_tags(str_replace('</span><span>', ' / ', $b[3]))], $m);
$text = array_column($boxes, 2);
$checks = [
    'title first, then line 1'  => array_slice($text, 0, 3) === ['PLANNED BY', '1', '—'],
    'title and line 1 same row' => ($boxes[0][1] ?? -1) === ($boxes[1][1] ?? -2) && $boxes[1][0] === $boxes[0][0] + 343,
    'line 4 in the next row'    => ($boxes[7][2] ?? '') === '4' && $boxes[7][1] > $boxes[0][1] && $boxes[7][0] === $boxes[0][0],
    'long name shortened'       => ($text[4] ?? '') === 'Juan D',
    'three names'               => ($text[6] ?? '') === 'Maria Santos / Juan D / Ana Reyes',
    'title not black'           => str_contains($html, 'background:#D9D9D9">'),
    'two long names'            => ($text[8] ?? '') === 'Daniela Louise D / Maria Elizabeth R',
    'short name rules'          => array_map(PlanExcel::shortName(...), ['Jhon Mark Malupa', 'Ricky D. Baldahay', 'Pedro Santos Jr.', 'Ana Reyes', 'Bartholomew']) === ['Jhon Mark M', 'Ricky B', 'Pedro S', 'Ana Reyes', 'Bartholomew'],
    'xlsx made'                 => str_starts_with($xlsx, "PK"),
];
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
