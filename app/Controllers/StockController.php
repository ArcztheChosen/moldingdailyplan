<?php

declare(strict_types=1);

/** Production stock (option A3, the user 2026-12-04): the material in the molding area and the shift's movements, from molding_resin.molding_movements. Admins only, read only. */
final class StockController
{
    public static function index(): void
    {
        Auth::requireRole('admin', 'mh'); Auth::requireArea('stock'); // admins (not Admin of Planner) and MH (the user, 2026-12-04)

        // ?date=2026-12-03&key=night shows another shift's movements; Shift::pick keeps it to today or earlier (or the next shift)
        $shift = Shift::pick((string) ($_GET['date'] ?? ''), (string) ($_GET['key'] ?? ''));
        // ?in=V|R|M = a pressed card: what came in for that form replaces the pools table (2026-12-08)
        $in = in_array($_GET['in'] ?? null, ['V', 'R', 'M'], true) ? $_GET['in'] : null;
        $error = null;
        $incoming = null;
        try {
            $pools = StockService::pools();
            $moves = StockService::movements($shift);
            $incoming = $in ? StockService::incoming($in, (int) ($_GET['p'] ?? 1)) : null;
        } catch (PDOException) {
            [$pools, $moves, $error] = [[], [], 'The molding area stock cannot be read (molding_resin.molding_pool or molding_movements is missing here, or the app has no SELECT on it).'];
        }

        $app = require __DIR__ . '/../Config/app.php';
        render('pages/stock', [
            'title'   => 'Production stock | ' . $app['name'],
            'noindex' => true,
            'script'  => 'stock',
            'wide'    => true,
            'pools'   => $pools,
            'moves'   => $moves,
            'shift'   => $shift,
            'error'   => $error,
            'in'      => $in,
            'incoming' => $incoming,
        ], 'app');
    }

    /** GET /stock/loaded: every sack the TC22 loaded into a machine in a shift (option C3, the user 2026-12-04). Admins only, read only. */
    public static function loaded(): void
    {
        Auth::requireRole('admin', 'mh'); Auth::requireArea('stock'); // admins (not Admin of Planner) and MH (the user, 2026-12-04)

        $shift = Shift::pick((string) ($_GET['date'] ?? ''), (string) ($_GET['key'] ?? ''));
        $error = null;
        try {
            $loads = StockService::loads($shift);
        } catch (PDOException) {
            [$loads, $error] = [[], 'The loads cannot be read (molding_resin.molding_movements is missing here, or the app has no SELECT on it).'];
        }

        $app = require __DIR__ . '/../Config/app.php';
        render('pages/stock-loaded', [
            'title'   => 'Loaded | ' . $app['name'],
            'noindex' => true,
            'script'  => 'stock-loaded',
            'wide'    => true,
            'loads'   => $loads,
            'lines'   => Database::connection()->query('SELECT name FROM production_lines ORDER BY id')->fetchAll(PDO::FETCH_COLUMN),
            'shift'   => $shift,
            'error'   => $error,
        ], 'app');
    }
}
