<?php

declare(strict_types=1);

/** Session, login state and CSRF tokens. */
final class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // Keep session files outside the web root.
        $dir = dirname(__DIR__, 2) . '/storage/sessions';
        if (is_dir($dir) && is_writable($dir)) {
            session_save_path($dir);
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', '28800'); // 8 hours
        session_name('planboard_session');
        session_set_cookie_params([
            'lifetime' => 0, // ends when the browser closes
            'path'     => url(),
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    /** Send guests to login and show a 403 page to users whose role is not allowed. */
    public static function requireRole(string ...$roles): void
    {
        if (!self::check()) {
            redirect('');
        }
        if (!in_array(self::user()['role'], $roles, true)) {
            http_response_code(403);
            render('errors/403', ['title' => 'Access denied', 'noindex' => true]);
            exit;
        }
    }

    /** @return array{id:int,employee_id:string,full_name:string,role:string}|null */
    public static function user(): ?array
    {
        // Read again from the database once per request (the user, 2026-11-19: Settings changes must apply at once): a
        // new role or name counts from the next page, and a user turned off (or removed) is logged out.
        static $fresh = false;
        if (!$fresh && isset($_SESSION['user'])) {
            $fresh = true;
            try {
                $stmt = Database::connection()->prepare('SELECT id, employee_id, full_name, role, is_active FROM users WHERE id = ?');
                $stmt->execute([(int) $_SESSION['user']['id']]);
                $row = $stmt->fetch();
            } catch (PDOException) {
                return $_SESSION['user']; // the database is down: keep the session as it is
            }
            if (!$row || !(int) $row['is_active']) {
                unset($_SESSION['user']);
                return null;
            }
            $_SESSION['user'] = ['id' => (int) $row['id'], 'employee_id' => $row['employee_id'], 'full_name' => $row['full_name'], 'role' => $row['role']];
        }

        return $_SESSION['user'] ?? null;
    }

    /** The "super admin": an admin whose employee ID is SUPER_ADMIN_EMPLOYEE_ID in .env (empty or missing: nobody). */
    /** An admin the super admin set as sub admin in Settings -> Users (the user, 2026-11-19): a limited Settings. */
    public static function isSubAdmin(): bool
    {
        $user = self::user();

        return $user !== null && $user['role'] === 'admin' && !self::isSuperAdmin() && in_array((int) $user['id'], AppSettings::subAdmins(), true);
    }

    /**
     * The side of a plain admin (Settings -> Users "Admin of", option B, the user 2026-12-01): 'planner', 'mh' or 'viewer'
     * (replaced 'scanner', 2026-12-04), null = All. The super admin and the sub admins are always All.
     */
    public static function sideOf(int $userId, string $employeeId): ?string
    {
        if (self::isSuperAdminId($employeeId) || in_array($userId, AppSettings::subAdmins(), true)) {
            return null;
        }

        return AppSettings::adminSides()[$userId] ?? null;
    }

    /** What each "Admin of" side may open (the user, 2026-12-04): Planner = the Plan side only, MH (2026-12-08) and Viewer = Production stock (and the Dashboard, open to all). All = every area. */
    private const SIDE_AREAS = ['planner' => ['planner'], 'mh' => ['stock'], 'viewer' => ['stock']];

    /**
     * Whether the signed-in user may use an area: 'planner' (Plan pages, Approvals), 'stock' (Production stock) or 'machines'
     * (Machine log, admins on All only). Roles are checked apart: for a non-admin, its role already decides.
     */
    public static function inArea(string $area): bool
    {
        $user = self::user();
        if ($user === null || $user['role'] !== 'admin') {
            return true;
        }
        $side = self::sideOf((int) $user['id'], (string) $user['employee_id']);

        return $side === null || in_array($area, self::SIDE_AREAS[$side] ?? [], true);
    }

    /** 403 page unless inArea($area). */
    public static function requireArea(string $area): void
    {
        if (!self::inArea($area)) {
            http_response_code(403);
            render('errors/403', ['title' => 'Access denied', 'noindex' => true]);
            exit;
        }
    }

    public static function isSuperAdmin(): bool
    {
        $user = self::user();

        return $user !== null && $user['role'] === 'admin' && self::isSuperAdminId((string) $user['employee_id']);
    }

    /** Is this employee ID the .env SUPER_ADMIN_EMPLOYEE_ID, with or without the A's of the ID card on either side ("A04260918A" = "04260918"; the user, 2026-12-01)? */
    public static function isSuperAdminId(string $employeeId): bool
    {
        $bare = fn (string $v) => preg_match('/^A(\d+)A$/i', $v, $m) ? $m[1] : $v;
        $id = trim((string) env('SUPER_ADMIN_EMPLOYEE_ID', ''));

        return $id !== '' && hash_equals($bare($id), $bare($employeeId));
    }

    /** @param array{id:int,employee_id:string,full_name:string,role:string} $user */
    public static function login(array $user): void
    {
        session_regenerate_id(true); // prevents session fixation
        $_SESSION['user'] = [
            'id'          => (int) $user['id'],
            'employee_id' => $user['employee_id'],
            'full_name'   => $user['full_name'],
            'role'        => $user['role'],
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
    }

    public static function csrfToken(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function verifyCsrf(?string $token): bool
    {
        return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }
}
