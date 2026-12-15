<?php

declare(strict_types=1);

/**
 * The record of the machines that were Different from plan (the user, 2026-12-15), for the admins' Record page.
 * Written every minute by MailJobs::run (capture); read by DashboardController::record. Table mismatch_log (migration 046):
 * one row per alert of MailJobs::alerts (the same rule as the board and the alert email). A row stays Open until the
 * machine is no longer different in its own shift; then it is "Plan changed" with the line's newest editor, because the
 * plan edit log (plan_line_edits) is kept only 7 days. Without migration 046 everything here does nothing.
 */
final class MismatchRecord
{
    public const PAGE = 10;
    private const WHY = ['wrong' => 'Different material', 'unknown' => 'Material not linked', 'part' => 'Different part / mold', 'both' => 'Part and material'];

    public static function whyLabel(?string $why): string
    {
        return self::WHY[(string) $why] ?? 'Different from plan';
    }

    /** Saves the alerts of $shift (the running one) and closes the ones that are gone. A missing table is not an error. */
    public static function capture(array $shift): void
    {
        try {
            $db = Database::connection();
            $jobs = MailJobs::alerts($shift);
            $insert = $db->prepare(
                'INSERT IGNORE INTO mismatch_log (alert_key, shift_date, shift, line, machine, part_code, part_name, plan_material, loaded_material, why, mh, loaded_at, first_seen)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $reopen = $db->prepare('UPDATE mismatch_log SET fixed_at = NULL, fixed_by = NULL WHERE alert_key = ? AND fixed_at IS NOT NULL');
            $keys = [];
            foreach ($jobs as $j) {
                $d = $j['data'];
                $keys[] = $j['key'];
                $insert->execute([$j['key'], $shift['date'], $shift['key'], $d['line'], $d['machine'], $d['part_code'], $d['part_name'], $d['plan_material'], $d['loaded_material'], $d['why'] ?? null, $d['mh'], $d['loaded_at']]);
                $reopen->execute([$j['key']]); // the plan was put back: it is different again
            }
            $open = $db->prepare('SELECT id, alert_key, line, first_seen FROM mismatch_log WHERE shift_date = ? AND shift = ? AND fixed_at IS NULL');
            $open->execute([$shift['date'], $shift['key']]);
            $edit = $db->prepare(
                'SELECT u.full_name FROM plan_line_edits e JOIN users u ON u.id = e.user_id JOIN production_lines l ON l.id = e.line_id
                 WHERE e.plan_date = ? AND e.shift = ? AND l.name = ? AND e.edited_at >= ? ORDER BY e.edited_at DESC LIMIT 1'
            );
            $close = $db->prepare('UPDATE mismatch_log SET fixed_at = NOW(), fixed_by = ? WHERE id = ?');
            foreach ($open->fetchAll() as $r) {
                if (in_array($r['alert_key'], $keys, true)) {
                    continue;
                }
                $edit->execute([$shift['date'], $shift['key'], $r['line'], $r['first_seen']]);
                $close->execute([$edit->fetchColumn() ?: null, $r['id']]);
            }
        } catch (PDOException) {
            // migration 046 not run yet
        }
    }

    /** @return ?array{since:?string, total:int, material:int, part:int, machines:int, open:int, fixed:int, lines:array<string,int>} null = migration 046 not run */
    public static function summary(array $f): ?array
    {
        try {
            [$where, $args] = self::where($f);
            $stmt = Database::connection()->prepare(
                "SELECT COUNT(*) AS total, MIN(first_seen) AS since, COUNT(DISTINCT line, machine) AS machines,
                        SUM(why IN ('wrong', 'unknown', 'both')) AS material, SUM(why IN ('part', 'both')) AS part,
                        SUM(fixed_at IS NULL) AS open, SUM(fixed_at IS NOT NULL) AS fixed FROM mismatch_log $where"
            );
            $stmt->execute($args);
            $r = $stmt->fetch();
            $lines = Database::connection()->prepare("SELECT line, COUNT(*) AS n FROM mismatch_log $where GROUP BY line ORDER BY n DESC, line");
            $lines->execute($args);

            return [
                'since' => $r['since'], 'total' => (int) $r['total'], 'material' => (int) $r['material'], 'part' => (int) $r['part'],
                'machines' => (int) $r['machines'], 'open' => (int) $r['open'], 'fixed' => (int) $r['fixed'],
                'lines' => array_map('intval', array_column($lines->fetchAll(), 'n', 'line')),
            ];
        } catch (PDOException) {
            return null;
        }
    }

    /** One page of rows (newest first); $page 0 = every row (the Excel). @return list<array> */
    public static function rows(array $f, int $page): array
    {
        try {
            [$where, $args] = self::where($f);
            $sql = "SELECT * FROM mismatch_log $where ORDER BY shift_date DESC, shift DESC, id DESC" . ($page > 0 ? ' LIMIT ' . self::PAGE . ' OFFSET ' . (($page - 1) * self::PAGE) : '');
            $stmt = Database::connection()->prepare($sql);
            $stmt->execute($args);

            return $stmt->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    /** Line => its machines, for the two filters: every active machine, plus any that is only in the record. @return array<string, list<string>> */
    public static function machines(): array
    {
        $out = [];
        try {
            $db = Database::connection();
            foreach ($db->query('SELECT l.name AS line, m.code FROM production_lines l JOIN ' . ScanService::machinesTable() . ' m ON m.line_id = l.id WHERE m.is_active = 1 ORDER BY l.id, m.sort_order, m.code') as $r) {
                $out[$r['line']][] = $r['code'];
            }
            foreach ($db->query('SELECT DISTINCT line, machine FROM mismatch_log ORDER BY line, machine') as $r) {
                if (!in_array($r['machine'], $out[$r['line']] ?? [], true)) {
                    $out[$r['line']][] = $r['machine'];
                }
            }
        } catch (PDOException) {
            // a table is missing: the pickers stay as they are
        }

        return $out;
    }

    public const RANGES = ['today' => 'Today', '7' => '7 days', '30' => '30 days', 'year' => 'This year'];

    /**
     * The bars of the chart: [label, plan changed, open] per bucket (an hour for Today, a day for 7 / 30 days, a month for the
     * year; empty buckets are zeros so the axis never skips) for the filters picked. @return list<array{0:string,1:int,2:int}>
     */
    public static function series(array $f): array
    {
        $range = $f['range'] ?? '7';
        $today = Shift::current()['date'];
        [$expr, $keys] = match ($range) {
            'today' => ['HOUR(first_seen)', array_map(fn (int $h) => [(string) $h, sprintf('%02d:00', $h)], range(0, 23))],
            'year' => ['MONTH(shift_date)', array_map(fn (int $m) => [(string) $m, date('M', mktime(0, 0, 0, $m, 1))], range(1, (int) date('n', strtotime($today))))],
            default => ['shift_date', array_map(fn (int $i) => [date('Y-m-d', strtotime("$today -$i day")), date('M j', strtotime("$today -$i day"))], range((int) $range - 1, 0))],
        };
        $out = array_column($keys, 1, 0);
        $out = array_map(fn (string $label) => [$label, 0, 0], $out);
        try {
            [$where, $args] = self::where($f);
            $stmt = Database::connection()->prepare("SELECT $expr AS k, SUM(fixed_at IS NOT NULL) AS fixed, SUM(fixed_at IS NULL) AS open FROM mismatch_log $where GROUP BY k");
            $stmt->execute($args);
            foreach ($stmt as $r) {
                if (isset($out[(string) $r['k']])) {
                    $out[(string) $r['k']] = [$out[(string) $r['k']][0], (int) $r['fixed'], (int) $r['open']];
                }
            }
        } catch (PDOException) {
            // migration 046 not run yet
        }

        return array_values($out);
    }

    /** The filters from the URL: range (today | 7 | 30 | year), line, machine, status (open | fixed). */
    public static function filters(): array
    {
        $get = fn (string $k) => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
        $status = $get('status');
        $range = $get('range');

        return ['range' => isset(self::RANGES[$range]) ? $range : '7', 'q' => mb_substr($get('q'), 0, 60), 'line' => $get('line'), 'machine' => $get('machine'), 'status' => in_array($status, ['open', 'fixed'], true) ? $status : ''];
    }

    private static function where(array $f): array
    {
        $where = $args = [];
        $today = Shift::current()['date'];
        match ($f['range'] ?? '7') {
            'today' => [$where[] = 'shift_date = ?', $args[] = $today],
            'year' => [$where[] = 'shift_date >= ?', $args[] = substr($today, 0, 4) . '-01-01'],
            default => [$where[] = 'shift_date >= ?', $args[] = date('Y-m-d', strtotime($today . ' -' . ((int) ($f['range'] ?? 7) - 1) . ' day'))],
        };
        foreach (['line' => 'line', 'machine' => 'machine'] as $key => $column) {
            if (($f[$key] ?? '') !== '') {
                $where[] = "$column = ?";
                $args[] = $f[$key];
            }
        }
        if (($f['q'] ?? '') !== '') { // the search box: part code or part name
            $where[] = '(part_code LIKE ? OR part_name LIKE ?)';
            array_push($args, '%' . $f['q'] . '%', '%' . $f['q'] . '%');
        }
        if (($f['status'] ?? '') !== '') {
            $where[] = $f['status'] === 'open' ? 'fixed_at IS NULL' : 'fixed_at IS NOT NULL';
        }

        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $args];
    }
}
