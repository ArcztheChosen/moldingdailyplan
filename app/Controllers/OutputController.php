<?php

declare(strict_types=1);

/** Output per line (2026-12-16): view only, for every signed-in role. */
final class OutputController
{
    private const ROLES = ['admin', 'planner']; // every admin and planner; not MH, Logistics, Scanner or Viewer (the user, 2026-12-16)

    public static function index(): void
    {
        Auth::requireRole(...self::ROLES);
        $app = require __DIR__ . '/../Config/app.php';
        render('pages/output', self::data() + ['title' => 'Output per line | ' . $app['name'], 'noindex' => true, 'wide' => true, 'script' => 'output'], 'app');
    }

    public static function excel(): void
    {
        Auth::requireRole(...self::ROLES);
        ['date' => $date, 'line' => $line, 'table' => $table] = self::data();
        $file = OutputExcel::build($line, $date, $table);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Output ' . preg_replace('/[^\w &-]/', '', $line) . ' ' . $date . '.xlsx"');
        header('Content-Length: ' . strlen($file));
        header('Cache-Control: no-store');
        echo $file;
        exit;
    }

    private static function data(): array
    {
        $now = Shift::current();
        $date = is_string($_GET['date'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date']) ? $_GET['date'] : $now['date'];
        $lines = OutputPerLine::lines();
        $line = is_string($_GET['line'] ?? null) && isset($lines[$_GET['line']]) ? $_GET['line'] : (string) array_key_first($lines);

        return ['date' => $date, 'today' => $now['date'], 'line' => $line, 'lines' => array_keys($lines), 'table' => OutputPerLine::forDate($date, $lines[$line] ?? [])];
    }
}
