<?php

declare(strict_types=1);

/**
 * Who is on each line of the Plan pages right now, and who edited each line last (option C, the user 2026-11-23).
 * Tables of migration 019 (planner_presence, plan_line_edits). Before it is run every read is empty and every write
 * is skipped, so the Plan pages keep working.
 */
final class PlannerActivity
{
    public const FRESH_SECONDS = 150; // a page sends its heartbeat every 20 s (a minimized one about once a minute); older than this = the person left

    /** The heartbeat of an open Plan page (a line) or machine page (a machine, its line follows). */
    public static function here(int $userId, array $shift, ?string $lineName, ?string $machineCode): void
    {
        $db = Database::connection();
        try {
            if ($machineCode !== null) {
                $stmt = $db->prepare('SELECT line_id FROM ' . ScanService::machinesTable() . ' WHERE code = ? AND is_active = 1');
                $stmt->execute([$machineCode]);
            } else {
                $stmt = $db->prepare('SELECT id FROM production_lines WHERE name = ?');
                $stmt->execute([(string) $lineName]);
            }
            $lineId = $stmt->fetchColumn();
            if ($lineId === false) {
                return;
            }
            $db->prepare('INSERT INTO planner_presence (user_id, plan_date, shift, line_id, machine_code, seen_at) VALUES (?, ?, ?, ?, ?, NOW())
                          ON DUPLICATE KEY UPDATE plan_date = VALUES(plan_date), shift = VALUES(shift), line_id = VALUES(line_id), machine_code = VALUES(machine_code), seen_at = NOW()')
                ->execute([$userId, $shift['date'], $shift['key'], (int) $lineId, $machineCode]);
        } catch (PDOException) {
            // migration 019 not run yet: nobody is shown
        }
    }

    /** A run was added, edited or removed on a machine: that line's "Last edit". */
    public static function edited(int $machineId, string $action, int $userId, array $shift): void
    {
        try {
            Database::connection()->prepare(
                'INSERT INTO plan_line_edits (plan_date, shift, line_id, user_id, machine_code, action, edited_at)
                 SELECT ?, ?, m.line_id, ?, m.code, ?, NOW() FROM ' . ScanService::machinesTable() . ' m WHERE m.id = ?
                 ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), machine_code = VALUES(machine_code), action = VALUES(action), edited_at = NOW()'
            )->execute([$shift['date'], $shift['key'], $userId, $action, $machineId]);
            self::cleanUp();
        } catch (PDOException) {
            // migration 019 not run yet
        }
    }

    /**
     * Keeps both tables small, run with every saved edit (the user, 2026-11-23: "every week mag clear"): last edits older
     * than 7 days and presence rows older than 1 day are deleted. A rolling 7 days, not a Monday reset, so the shift
     * before still has its last edit. No MariaDB event (that needs event_scheduler switched on in XAMPP).
     * Also run when the Plan page opens (the user, 2026-11-23), so it cleans on days without edits too. Only these two
     * tables, by name; a failure never stops the page or the save.
     */
    public static function cleanUp(): void
    {
        try {
            $db = Database::connection();
            $db->exec('DELETE FROM plan_line_edits WHERE plan_date < CURDATE() - INTERVAL ' . self::KEEP_DAYS . ' DAY');
            $db->exec('DELETE FROM planner_presence WHERE seen_at < NOW() - INTERVAL 1 DAY');
        } catch (PDOException) {
            // migration 019 not run yet, or the database is busy: the next save or page open tries again
        }
    }

    public const KEEP_DAYS = 7;

    /** The machine and shift of a run (before it is changed or removed), or null. @return array{machine:int,date:string,shift:string}|null */
    public static function runOf(int $itemId): ?array
    {
        $stmt = Database::connection()->prepare('SELECT machine_id, plan_date, shift FROM plan_items WHERE id = ?');
        $stmt->execute([$itemId]);
        $row = $stmt->fetch();

        return $row ? ['machine' => (int) $row['machine_id'], 'date' => (string) $row['plan_date'], 'shift' => (string) $row['shift']] : null;
    }

    /**
     * For /planner/data and the heartbeat: by line name, the people on it now (this shift, seen in the last 60 s) and
     * its last edit; editors = everyone who edited it this shift, by their last edit, oldest first (PLANNED BY, migration 039).
     * @return array{presence: array<string, list<array>>, last_edits: array<string, array>, editors: array<string, list<string>>}
     */
    public static function forShift(array $shift, int $me): array
    {
        $db = Database::connection();
        $presence = $edits = $editors = [];
        try {
            $stmt = $db->prepare(
                'SELECT l.name AS line, u.id, u.full_name, p.machine_code FROM planner_presence p
                 JOIN users u ON u.id = p.user_id JOIN production_lines l ON l.id = p.line_id
                 WHERE p.plan_date = ? AND p.shift = ? AND p.seen_at >= NOW() - INTERVAL ' . self::FRESH_SECONDS . ' SECOND AND u.is_active = 1
                 ORDER BY u.full_name'
            );
            $stmt->execute([$shift['date'], $shift['key']]);
            foreach ($stmt as $r) {
                $presence[$r['line']][] = ['id' => (int) $r['id'], 'name' => $r['full_name'], 'initials' => self::initials((string) $r['full_name']), 'machine' => $r['machine_code'], 'me' => (int) $r['id'] === $me];
            }
            $stmt = $db->prepare(
                'SELECT l.name AS line, u.full_name, e.machine_code, e.action, e.edited_at FROM plan_line_edits e
                 JOIN users u ON u.id = e.user_id JOIN production_lines l ON l.id = e.line_id
                 WHERE e.plan_date = ? AND e.shift = ? ORDER BY e.edited_at'
            );
            $stmt->execute([$shift['date'], $shift['key']]);
            foreach ($stmt as $r) { // oldest first, so the newest row of a line is its last edit
                $edits[$r['line']] = ['name' => $r['full_name'], 'machine' => $r['machine_code'], 'action' => $r['action'], 'time' => date('H:i', strtotime((string) $r['edited_at']))];
                $editors[$r['line']][] = (string) $r['full_name'];
            }
        } catch (PDOException) {
            // migration 019 not run yet: nothing to show
        }

        return ['presence' => $presence, 'last_edits' => $edits, 'editors' => $editors];
    }

    /** "Jhon Mark Malupa" -> "JM": the first letters of the first and the last word. */
    public static function initials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $first = mb_substr($words[0] ?? '?', 0, 1);
        $last = count($words) > 1 ? mb_substr((string) end($words), 0, 1) : '';

        return mb_strtoupper($first . $last);
    }
}
