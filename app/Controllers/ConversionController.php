<?php

declare(strict_types=1);

/** Conversion Monitoring (2026-12-17): planners and admins see and type it (the user: "Planner / Admin lang"). */
final class ConversionController
{
    private const ROLES = ['admin', 'planner'];

    public static function index(): void
    {
        Auth::requireRole(...self::ROLES);
        $app = require __DIR__ . '/../Config/app.php';
        $data = self::data();
        render('pages/conversion', $data + ConversionMonitor::rows($data['shift']['date'], $data['shift']['key'], $data['group'])
            + ['title' => 'Conversion Monitoring | ' . $app['name'], 'noindex' => true, 'wide' => true, 'script' => 'conversion'], 'app');
    }

    /** The MONITORING sheet drawn like the Excel, view only, with the Excel's two header notes beside it (the user 2026-12-18). */
    public static function preview(): void
    {
        Auth::requireRole(...self::ROLES);
        $app = require __DIR__ . '/../Config/app.php';
        $data = self::data();
        render('pages/conversion-preview', $data + ConversionMonitor::rows($data['shift']['date'], $data['shift']['key'], $data['group'])
            + ['title' => 'Conversion Preview | ' . $app['name'], 'noindex' => true, 'wide' => true, 'script' => 'conversion-preview'], 'app');
    }

    public static function excel(): void
    {
        Auth::requireRole(...self::ROLES);
        ['shift' => $shift, 'group' => $group] = self::data();
        $file = ConversionMonitor::excel(ConversionMonitor::rows($shift['date'], $shift['key'], $group)['rows'], $shift['date']);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Conversion Line ' . $group . ' ' . $shift['date'] . ' ' . ($shift['key'] === Shift::DAY ? 'DS' : 'NS') . '.xlsx"');
        header('Content-Length: ' . strlen($file));
        header('Cache-Control: no-store');
        echo $file;
        exit;
    }

    /** One typed cell: {id, field, value} -> the run again (its Total, Discrepancy). */
    public static function save(): void
    {
        if (!Auth::check() || !in_array(Auth::user()['role'], self::ROLES, true)) {
            json_response(['ok' => false, 'error' => 'forbidden'], 403);
        }
        if (!Auth::verifyCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            json_response(['ok' => false, 'error' => 'csrf'], 400);
        }
        $body = json_decode((string) file_get_contents('php://input'), true);
        $id = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || !is_string($body['field'] ?? null) || !is_scalar($body['value'] ?? null)) {
            json_response(['ok' => false, 'error' => 'invalid'], 422);
        }
        try {
            $error = ConversionMonitor::save($id, $body['field'], (string) $body['value'], (int) Auth::user()['id']);
        } catch (PDOException) {
            json_response(['ok' => false, 'error' => 'Could not save. Run database/migrations/050_conversion_logs.sql first.'], 500);
        }
        if ($error !== null) {
            json_response(['ok' => false, 'error' => $error], $error === 'not_found' ? 404 : 422);
        }
        json_response(['ok' => true, 'row' => ConversionMonitor::one($id)]);
    }

    /** The Note modal: {column, note} -> saved for that column (an empty note removes it). */
    public static function note(): void
    {
        if (!Auth::check() || !in_array(Auth::user()['role'], self::ROLES, true)) {
            json_response(['ok' => false, 'error' => 'forbidden'], 403);
        }
        if (!Auth::verifyCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            json_response(['ok' => false, 'error' => 'csrf'], 400);
        }
        $body = json_decode((string) file_get_contents('php://input'), true);
        if (!is_string($body['column'] ?? null) || !is_string($body['note'] ?? null)) {
            json_response(['ok' => false, 'error' => 'invalid'], 422);
        }
        try {
            $error = ConversionMonitor::saveNote($body['column'], $body['note'], (int) Auth::user()['id']);
        } catch (PDOException) {
            json_response(['ok' => false, 'error' => 'Could not save. Run database/migrations/051_conversion_notes.sql in phpMyAdmin first.'], 500);
        }
        json_response($error === null ? ['ok' => true] : ['ok' => false, 'error' => $error], $error === null ? 200 : 422);
    }

    /** The picked shift (the shift running now by default; planned shifts ahead too) and line pair. */
    private static function data(): array
    {
        $now = Shift::current();
        $date = is_string($_GET['date'] ?? null) ? $_GET['date'] : $now['date'];
        $shift = Shift::pick($date, is_string($_GET['shift'] ?? null) ? $_GET['shift'] : $now['key'], null, Shift::PLAN_AHEAD_DAYS);
        $group = is_string($_GET['line'] ?? null) && isset(ConversionMonitor::GROUPS[$_GET['line']]) ? $_GET['line'] : '1-2';
        [, $end] = Shift::bounds($shift);

        return ['shift' => $shift, 'group' => $group, 'ended' => strtotime($end) <= time(), 'lastDate' => Shift::lastPlanDate()];
    }
}
