<?php

declare(strict_types=1);

/** System-wide switches of the Settings page (table app_settings, database/migrations/014_app_settings.sql). */
final class AppSettings
{
    /** name => default value, used while no row is saved (or before migration 014 is run). */
    public const DEFAULTS = [
        'board_planned_by' => '1', 'board_no_output' => '1', // "Planned by" under Last shift on the Dashboard and Machine Board (Settings -> General, the user 2026-12-11)
        'board_card_view' => '1', // an eye on each Machine board card opens it large (replaced board_hover_zoom, 2026-11-17)
        // the admins the super admin made sub admins, as user ids "3,7" (the user, 2026-11-19); shortcut: 255 characters
        // hold about 50 ids, a column on users is the upgrade if more are ever needed
        'sub_admins' => '',
        'alert_sound' => 'horn', // the /board alert sound, a key of Config/alert_sounds.php (the user, 2026-11-23)
        // the side of each plain admin, "3:planner,7:mh"; not listed = All (option B, the user 2026-12-01). It also
        // decides who verifies the plan (Planner only), replacing the "Can verify" list ('verifiers', 2026-11-25)
        'admin_sides' => '',
        'receivers' => '',
        'plan_copy_date' => '0', // Copy on the Plan may copy from any picked date, not only the 2 shifts before (the user 2026-12-14: off at first)
        'plan_calendar' => '1', // the calendar header of the Plan page; off = the old one (the user 2026-12-17)
        'plan_signoff' => '1', // the Sign-off card on the Sheet preview + names in the Excel; off = signed on paper (the user, 2026-11-25)
        // a closed red alert comes back while the machine is still different from plan (option B, the user 2026-12-01)
        'alert_again' => '1',
        'alert_again_min' => '30', // 15, 30 or 60
        'alert_email' => '1', // the alert email on/off (Settings -> Alerts, the user 2026-12-10); no receivers = none sent
    ];

    public const ALERT_AGAIN_MINUTES = [15, 30, 60];

    /** Minutes after which a closed red alert that is not fixed comes back; 0 = off. */
    public static function alertAgain(): int
    {
        $min = (int) self::get('alert_again_min');

        return self::on('alert_again') && in_array($min, self::ALERT_AGAIN_MINUTES, true) ? $min : 0;
    }

    /** The picked alert sound: its key, name and asset URL (an unknown key = the first sound). @return array{key:string,name:string,url:string} */
    public static function alertSound(): array
    {
        $sounds = require __DIR__ . '/../Config/alert_sounds.php';
        $key = self::get('alert_sound');
        $key = isset($sounds[$key]) ? $key : array_key_first($sounds);

        return ['key' => $key, 'name' => $sounds[$key]['name'], 'url' => asset('sounds/' . $sounds[$key]['file'])];
    }

    public static function get(string $name): string
    {
        try {
            $stmt = Database::connection()->prepare('SELECT value FROM app_settings WHERE name = ?');
            $stmt->execute([$name]);
            $value = $stmt->fetchColumn();
        } catch (PDOException) {
            $value = false; // no table yet: the public board must still open
        }

        return $value === false ? self::DEFAULTS[$name] : (string) $value;
    }

    /** @return list<int> the user ids of the sub admins */
    public static function subAdmins(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', self::get('sub_admins')))));
    }

    public const ADMIN_SIDES = ['planner', 'mh', 'admin']; // the user 2026-12-10: no All and no Viewer (now a role); an admin not listed has no side yet

    /** @return array<int,string> user id => 'planner' | 'mh' | 'admin' (admins with no side yet are not listed) */
    public static function adminSides(): array
    {
        $out = [];
        foreach (array_filter(explode(',', self::get('admin_sides'))) as $pair) {
            [$id, $side] = explode(':', $pair) + [1 => ''];
            if ((int) $id > 0 && in_array($side, self::ADMIN_SIDES, true)) {
                $out[(int) $id] = $side;
            }
        }

        return $out;
    }

    public static function on(string $name): bool
    {
        return self::get($name) === '1';
    }

    /** Saves one known setting; throws if the table does not exist yet. */
    public static function set(string $name, string $value, int $userId): void
    {
        Database::connection()->prepare('INSERT INTO app_settings (name, value, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value), updated_by = VALUES(updated_by)')
            ->execute([$name, $value, $userId]);
    }
}
