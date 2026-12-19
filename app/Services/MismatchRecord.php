<?php

declare(strict_types=1);

/**
 * The record of the machines that were Different from plan (the user, 2026-12-15), for the admins' Record page.
 * Written every minute by MailJobs::run (capture); read by DashboardController::record. Table mismatch_log (migration 046):
 * one row per alert of MailJobs::alerts (the same rule as the board and the alert email). A row stays Open until the
 * machine is no longer different in its own shift; then it is "Plan changed" with the line's newest editor, because the
 * plan edit log (plan_line_edits) is kept only 7 days. Without migration 046 everything here does nothing.
 * Migration 047 (the user, 2026-12-16): a planner verifies the cause, and the alert email waits for an admin's Send or
 * HOLD_MINUTES. Without 047 the emails go out at once, as before.
 */
final class MismatchRecord
{
    public const PAGE = 10;
    private const WHY = ['wrong' => 'Different material', 'unknown' => 'Material not linked', 'part' => 'Different part / mold', 'both' => 'Part and material'];

    public const HOLD_MINUTES = 60;
    public const CAUSES = ['Wrong sack', 'Plan not updated', 'Material not linked', 'Scan mistake', 'Other'];

    /** Migration 047 is run. */
    public static function ready(): bool
    {
        static $ready = null;
        if ($ready === null) {
            try {
                Database::connection()->query('SELECT cause, verified_at, mailed_at FROM mismatch_log LIMIT 0');
                $ready = true;
            } catch (PDOException) {
                $ready = false;
            }
        }

        return $ready;
    }

    /** Who gets the pop-up and may verify: every planner, and the Admin of Planner. */
    public static function canVerify(): bool
    {
        $u = Auth::user();

        return $u !== null && ($u['role'] === 'planner' || ($u['role'] === 'admin' && Auth::sideOf((int) $u['id'], (string) $u['employee_id']) === 'planner'));
    }

    /** "Wrong sack · swapped with 1S4"; Other shows only what was typed. */
    public static function causeText(array $r): string
    {
        $cause = (string) ($r['cause'] ?? '');
        $note = trim((string) ($r['cause_note'] ?? ''));

        return $cause === 'Other' ? $note : implode(' · ', array_filter([$cause, $note]));
    }

    public static function statusLabel(array $r): string
    {
        return $r['fixed_at'] === null ? 'Open' : (trim((string) $r['fixed_by']) !== '' ? 'Plan changed' : 'Fixed'); // no editor: the sack was changed
    }

    /** Open and not yet verified (what the pop-up shows), the oldest first. @return list<array> */
    public static function waiting(): array
    {
        if (!self::ready()) {
            return [];
        }

        $now = Shift::current(); // this shift and the one before: an ended shift's rows stay Open, older ones are stale
        $before = Shift::previous($now);
        $stmt = Database::connection()->prepare(
            'SELECT *, GREATEST(0, ' . self::HOLD_MINUTES . ' - TIMESTAMPDIFF(MINUTE, first_seen, NOW())) AS mins_left FROM mismatch_log
             WHERE verified_at IS NULL AND fixed_at IS NULL AND ((shift_date = ? AND shift = ?) OR (shift_date = ? AND shift = ?)) ORDER BY first_seen, id'
        );
        $stmt->execute([$now['date'], $now['key'], $before['date'], $before['key']]);

        return $stmt->fetchAll();
    }

    /** Saves the cause on every row of $ids still unverified; returns how many. @param list<int> $ids */
    public static function verify(array $ids, string $cause, string $note, string $by): int
    {
        if ($ids === [] || !self::ready()) {
            return 0;
        }
        $stmt = Database::connection()->prepare(
            'UPDATE mismatch_log SET cause = ?, cause_note = ?, verified_by = ?, verified_at = NOW()
             WHERE verified_at IS NULL AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')'
        );
        $stmt->execute([$cause, $note !== '' ? $note : null, $by, ...$ids]);

        return $stmt->rowCount();
    }

    /** The rows whose hold is over: verified (fixed or not) or still different. A fixed one nobody verified is never sent. */
    public static function due(): array
    {
        return Database::connection()->query(
            'SELECT * FROM mismatch_log WHERE mailed_at IS NULL AND (verified_at IS NOT NULL OR fixed_at IS NULL)
             AND first_seen <= NOW() - INTERVAL ' . self::HOLD_MINUTES . ' MINUTE AND first_seen >= NOW() - INTERVAL 12 HOUR ORDER BY first_seen, id'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM mismatch_log WHERE id = ?');
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    public static function mailed(int $id, string $by): void
    {
        Database::connection()->prepare('UPDATE mismatch_log SET mailed_at = NOW(), mailed_by = ? WHERE id = ? AND mailed_at IS NULL')->execute([$by, $id]);
    }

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
            $keys = array_column($jobs, 'key');
            $ready = self::ready();
            // the same run loaded wrong again before anyone verified: still one entry, and its hour does not start over
            $again = $ready ? $db->prepare(
                'UPDATE mismatch_log SET alert_key = ?, part_code = ?, part_name = ?, loaded_material = ?, why = ?, mh = ?, loaded_at = ?
                 WHERE alert_key LIKE ? AND fixed_at IS NULL AND verified_at IS NULL AND mailed_at IS NULL' . ($keys ? ' AND alert_key NOT IN (' . implode(',', array_fill(0, count($keys), '?')) . ')' : '') . ' LIMIT 1'
            ) : null;
            $known = $db->prepare('SELECT 1 FROM mismatch_log WHERE alert_key = ?');
            foreach ($jobs as $j) {
                $d = $j['data'];
                if ($again !== null) {
                    $known->execute([$j['key']]);
                    if (!$known->fetchColumn()) {
                        $run = substr($j['key'], 0, strrpos($j['key'], '|') + 1); // date|shift|machine|run|
                        $again->execute([$j['key'], $d['part_code'], $d['part_name'], $d['loaded_material'], $d['why'] ?? null, $d['mh'], $d['loaded_at'], $run . '%', ...$keys]);
                    }
                }
                $insert->execute([$j['key'], $shift['date'], $shift['key'], $d['line'], $d['machine'], $d['part_code'], $d['part_name'], $d['plan_material'], $d['loaded_material'], $d['why'] ?? null, $d['mh'], $d['loaded_at']]);
                $reopen->execute([$j['key']]); // the plan was put back: it is different again
                if ($ready) {
                    $db->prepare('UPDATE mismatch_log SET it_operator = ? WHERE alert_key = ?')->execute([$d['it_operator'], $j['key']]);
                }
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

    /** The filters from the URL: range (today | 7 | 30 | year), line, machine, status (open | fixed). */
    public static function filters(): array
    {
        $get = fn (string $k) => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
        $status = $get('status');
        $range = $get('range');

        return ['range' => isset(self::RANGES[$range]) ? $range : '7', 'q' => mb_substr($get('q'), 0, 60), 'line' => $get('line'), 'machine' => $get('machine'), 'status' => in_array($status, ['open', 'fixed'], true) ? $status : 'all']; // All first (the user, 2026-12-17)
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
        if (($f['shift'] ?? '') !== '') { // one shift (the headline's "active now")
            $where[] = 'shift = ?';
            $args[] = $f['shift'];
        }
        if (in_array($f['status'] ?? '', ['open', 'fixed'], true)) {
            $where[] = $f['status'] === 'open' ? 'fixed_at IS NULL' : 'fixed_at IS NOT NULL';
        }

        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $args];
    }
}
