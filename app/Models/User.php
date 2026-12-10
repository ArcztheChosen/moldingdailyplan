<?php

declare(strict_types=1);

final class User
{
    /** Role => name in the UI. 'scanner' is kept for the old scanner account (linked to another system, the user 2026-12-04: do not touch it) but is not offered any more. */
    public const ROLE_NAMES = ['admin' => 'Admin', 'planner' => 'Planner', 'mh' => 'MH', 'logistics' => 'Logistics', 'scanner' => 'Scanner', 'viewer' => 'Viewer'];
    public const ROLES = ['admin', 'planner', 'mh', 'logistics', 'scanner', 'viewer'];
    /** The roles a new user can get (migration 040 adds mh and logistics, 044 viewer). */
    public const NEW_ROLES = ['admin', 'planner', 'mh', 'logistics', 'viewer'];

    /**
     * The exact employee ID, then the same digits with or without the two A's of the ID card ("A04260206A" = "04260206";
     * the user, 2026-11-19 and 2026-12-01: the A's were removed from the table, the scanned card still has them).
     * @return array{id:int,employee_id:string,full_name:string,role:string}|null
     */
    public static function findActiveByEmployeeId(string $employeeId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, employee_id, full_name, role FROM users WHERE employee_id = ? AND is_active = 1 LIMIT 1'
        );
        // the scanned ID card says "A04260206A"; since 2026-12-01 the table holds "04260206" (the user removed the A's), so a
        // scanned A...A also tries the digits inside, and typed digits still try the A...A form
        $digits = preg_match('/^A(\d+)A$/i', $employeeId, $m) ? $m[1] : (ctype_digit($employeeId) ? $employeeId : null);
        foreach ($digits === null ? [$employeeId] : array_unique([$employeeId, $digits, 'A' . $digits . 'A']) as $id) {
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            if ($user) {
                return $user;
            }
        }

        return null;
    }

    /** Every user for the Settings page: active ones first, then by role (admins first, the user 2026-12-04), then by name. */
    public static function all(): array
    {
        return Database::connection()->query("SELECT id, employee_id, full_name, role, is_active FROM users ORDER BY is_active DESC, FIELD(role, 'admin', 'planner', 'mh', 'logistics', 'viewer', 'scanner'), full_name")->fetchAll();
    }

    /** @return string|null an error code: invalid | taken */
    public static function add(string $employeeId, string $fullName, string $role): ?string
    {
        // the A's of the ID card come off by themselves: "A01261007A" is saved as "01261007" like the rest (the user, 2026-12-01)
        $employeeId = preg_match('/^A(\d+)A$/i', $employeeId, $m) ? $m[1] : $employeeId;
        if (!preg_match('/^\S{1,30}$/', $employeeId) || $fullName === '' || mb_strlen($fullName) > 150 || !in_array($role, self::NEW_ROLES, true)) {
            return 'invalid';
        }
        $stmt = Database::connection()->prepare('SELECT 1 FROM users WHERE employee_id IN (?, ?)'); // with or without the A's is the same person
        $stmt->execute([$employeeId, 'A' . $employeeId . 'A']);
        if ($stmt->fetchColumn()) {
            return 'taken';
        }
        Database::connection()->prepare('INSERT INTO users (employee_id, full_name, role, is_active) VALUES (?, ?, ?, 1)')
            ->execute([$employeeId, $fullName, $role]);

        return null;
    }

    /** Changes the role and the active flag. No delete: scan_logs and plan_notes keep the user's name. @return string|null an error code */
    public static function update(int $id, string $role, bool $active): ?string
    {
        if (!in_array($role, self::ROLES, true)) {
            return 'invalid';
        }
        $stmt = Database::connection()->prepare('UPDATE users SET role = ?, is_active = ? WHERE id = ?');
        $stmt->execute([$role, $active ? 1 : 0, $id]);

        return null;
    }
}
