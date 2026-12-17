<?php

declare(strict_types=1);

/**
 * Parts run on a machine they are not registered for, and the super admin's decision (table part_approvals,
 * database/migrations/015_part_approvals.sql; the user's request, 2026-11-19). The Scanner accepts such a part
 * silently; saving the scan records a pending request here; Settings -> Approvals approves or rejects it. An approved
 * row counts as an approval inside this system only (production_monitoring is never written to).
 * Before migration 015 is run every read gives nothing and every write is skipped, so the Scanner keeps working.
 */
final class PartApprovals
{
    /** The rows of one status as machine code => part key => true (the board and the Scanner's suggestions). */
    public static function byMachine(string $status): array
    {
        $map = [];
        foreach (self::rows('SELECT machine_code, part_key FROM part_approvals WHERE status = ?', [$status]) as $r) {
            $map[(string) $r['machine_code']][(string) $r['part_key']] = true;
        }

        return $map;
    }

    /** The parts approved here for one machine: code and name as they were scanned. */
    public static function approvedFor(string $machineCode): array
    {
        return self::rows("SELECT part_key, part_code, part_name FROM part_approvals WHERE status = 'approved' AND machine_code = ? ORDER BY part_code", [$machineCode]);
    }

    /** A saved scan of a part not registered for the machine: a new pending request, or one more scan of an open one. */
    public static function record(array $machine, string $partKey, string $partCode, ?string $partName, int $userId): void
    {
        try {
            Database::connection()->prepare(
                'INSERT INTO part_approvals (machine_id, machine_code, part_key, part_code, part_name, requested_by)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE scans = scans + 1, last_scan_at = CURRENT_TIMESTAMP'
            )->execute([$machine['id'], $machine['code'], $partKey, $partCode, $partName, $userId]);
        } catch (PDOException) {
            // no table yet (migration 015 not run): the scan itself is saved, the request is not
        }
    }

    /**
     * Settings -> Approvals (option A, the user's choice, 2026-11-19): one list of a status (pending / approved /
     * rejected, newest first, up to 100), narrowed by a search on the machine code, the part code or the part name,
     * plus the number of requests of each status for the chips.
     */
    public static function forSettings(string $status, string $q): array
    {
        $sql = 'SELECT a.*, r.full_name AS requested_name, d.full_name AS decided_name
                FROM part_approvals a JOIN users r ON r.id = a.requested_by LEFT JOIN users d ON d.id = a.decided_by
                WHERE a.status = ?';
        $params = [$status];
        if ($q !== '') {
            $sql .= ' AND (a.machine_code LIKE ? OR a.part_code LIKE ? OR a.part_key LIKE ? OR a.part_name LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $key = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', $q)); // "1272729-01" finds part_key 127272901
            array_push($params, $like, $like, $key === '' ? $like : '%' . $key . '%', $like);
        }
        $sql .= $status === 'pending' ? ' ORDER BY a.last_scan_at DESC LIMIT 100' : ' ORDER BY a.decided_at DESC LIMIT 100';
        $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
        foreach (self::rows('SELECT status, COUNT(*) AS n FROM part_approvals GROUP BY status') as $c) {
            $counts[(string) $c['status']] = (int) $c['n'];
        }

        return ['requests' => self::withRun(self::rows($sql, $params)), 'counts' => $counts];
    }

    /**
     * Each request with 'run': the latest planned run of its part on its machine (null = none), so the status the planner
     * put on a 4M run is seen next to the request (the user, 2026-12-17: it gets changed, and the part is still 4M).
     */
    private static function withRun(array $requests): array
    {
        if ($requests === []) {
            return [];
        }
        $ids = implode(',', array_unique(array_map(fn (array $a) => (int) $a['machine_id'], $requests)));
        $runs = [];
        foreach (self::rows("SELECT machine_id, part_code, status, status_name, plan_date, shift FROM plan_items WHERE part_code IS NOT NULL AND machine_id IN ($ids) ORDER BY plan_date, shift, id") as $r) {
            $runs[$r['machine_id'] . '|' . ScanService::normPart((string) $r['part_code'])][] = $r;
        }

        return array_map(function (array $a) use ($runs): array {
            // once approved the part is registered and later runs are rightly not 4M: look only up to the day of the approval
            $until = $a['status'] === 'approved' ? substr((string) $a['decided_at'], 0, 10) : '9999-12-31';
            $seen = array_filter($runs[$a['machine_id'] . '|' . $a['part_key']] ?? [], fn (array $r) => $r['plan_date'] <= $until);

            return $a + ['run' => $seen ? end($seen) : null];
        }, $requests);
    }

    public static function pendingCount(): int
    {
        return (int) (self::rows("SELECT COUNT(*) AS n FROM part_approvals WHERE status = 'pending'")[0]['n'] ?? 0);
    }

    /** Approve or reject one request (or change an earlier decision). Throws when the table does not exist yet. */
    public static function decide(int $id, string $status, int $userId): void
    {
        Database::connection()->prepare('UPDATE part_approvals SET status = ?, decided_by = ?, decided_at = CURRENT_TIMESTAMP WHERE id = ?')
            ->execute([$status, $userId, $id]);
    }

    private static function rows(string $sql, array $params = []): array
    {
        try {
            $stmt = Database::connection()->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (PDOException) {
            return []; // migration 015 not run yet
        }
    }
}
