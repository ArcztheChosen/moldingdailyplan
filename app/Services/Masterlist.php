<?php

declare(strict_types=1);

/**
 * The planner's own masterlist (the user, 2026-12-01; migration 027): one row per part + mold (+ ELASTOMER / SHAFT),
 * edited on Plan -> Masterlist. Feeds the Mats formula (cavity, PW, RW). Machines are kept as typed; they do not change
 * "Registered" (DOMAIN question 26 parked).
 */
final class Masterlist
{
    /** Every row, by part code then mold. Empty when migration 027 has not been run. */
    public static function all(): array
    {
        try {
            return Database::connection()->query('SELECT * FROM planner_masterlist ORDER BY part_key, mold, extra')->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    /** Every machine code, upper case (the page marks a typed machine that is not one of them). */
    public static function machineCodes(): array
    {
        return array_map('strtoupper', Database::connection()->query('SELECT code FROM ' . ScanService::machinesTable())->fetchAll(PDO::FETCH_COLUMN));
    }

    /** part key => mold => [cavity, PW, RW], only rows with all three (the first ELASTOMER / SHAFT row wins). null = no table yet. */
    public static function weights(): ?array
    {
        try {
            $rows = Database::connection()->query('SELECT part_key, mold, cavity, pw, rw FROM planner_masterlist WHERE cavity > 0 AND pw IS NOT NULL AND rw IS NOT NULL ORDER BY id')->fetchAll();
        } catch (PDOException) {
            return null;
        }
        $all = [];
        foreach ($rows as $r) {
            $all[$r['part_key']][(int) $r['mold']] ??= [(int) $r['cavity'], (float) $r['pw'], (float) $r['rw']];
        }

        return $all;
    }

    /**
     * Adds ($id null) or changes one row. @return string|null an error for the page, or null when saved.
     * @param array{part_code:string, mold:string, extra:string, part_name:string, material:string, cavity:string, pw:string, rw:string, machines:string} $in
     */
    public static function save(?int $id, array $in, int $userId): ?string
    {
        $text = fn (string $k, int $max) => mb_substr(trim((string) preg_replace('/\s+/u', ' ', (string) ($in[$k] ?? ''))), 0, $max);
        // "1580906-00 #3" typed as the Part Code: the code, and #3 as the Mold # when that box is empty (2026-12-01)
        [$code, $codeMold] = array_map('trim', explode('#', $text('part_code', 40), 2)) + [1 => ''];
        $key = ScanService::normPart($code);
        if ($key === '') {
            return 'Type a Part Code.';
        }
        $mold = $text('mold', 5) !== '' ? $text('mold', 5) : $codeMold;
        if ($mold !== '' && !ctype_digit(ltrim($mold, '#'))) {
            return 'Mold # is a number (0 = none).';
        }
        // '' = not known (null), a number >= 0, else false (refused)
        $num = function (string $k) use ($in): float|false|null {
            $v = trim((string) ($in[$k] ?? ''));
            return $v === '' ? null : (is_numeric($v) && $v >= 0 ? (float) $v : false);
        };
        [$cavity, $pw, $rw] = [$num('cavity'), $num('pw'), $num('rw')];
        if ($cavity === false || $pw === false || $rw === false || ($cavity !== null && ($cavity < 1 || floor($cavity) !== $cavity))) {
            return 'Cavity is a whole number; PW and RW are grams (numbers).';
        }
        $machines = implode(', ', array_unique(preg_split('/[\s,;\/]+/', $text('machines', 600), -1, PREG_SPLIT_NO_EMPTY)));
        $row = [$code, $key, (int) ltrim($mold, '#'), strtoupper($text('extra', 20)), $text('part_name', 150), $text('material', 150) ?: null, $cavity === null ? null : (int) $cavity, $pw, $rw, $machines, $userId];
        try {
            $db = Database::connection();
            if ($id === null) { // a new part + mold; one already listed is refused below (1062), never overwritten
                $db->prepare('INSERT INTO planner_masterlist (part_code, part_key, mold, extra, part_name, material, cavity, pw, rw, machines, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($row);
            } else {
                $db->prepare('UPDATE planner_masterlist SET part_code = ?, part_key = ?, mold = ?, extra = ?, part_name = ?, material = ?, cavity = ?, pw = ?, rw = ?, machines = ?, updated_by = ? WHERE id = ?')->execute([...$row, $id]);
            }
        } catch (PDOException $e) {
            return $e->errorInfo[1] === 1062 ? "$code #" . $row[2] . ' is already in the masterlist. Search it and pick its row to change it.' : 'Could not save. Run database/migrations/027_planner_masterlist.sql first.';
        }

        return null;
    }

    /**
     * Deletes one part + mold row (slide + confirm on the page, option A, the user 2026-12-03). Runs already planned keep
     * their own code, name and material; this mold loses its PW / RW / Cavity and its machines (Registered).
     * @return array{part_code:string, label:string}|null null when the row is not there (deleted already)
     */
    public static function delete(int $id): ?array
    {
        $db = Database::connection();
        $stmt = $db->prepare('SELECT part_code, mold, extra FROM planner_masterlist WHERE id = ?');
        $stmt->execute([$id]);
        $r = $stmt->fetch();
        if ($r === false) {
            return null;
        }
        $db->prepare('DELETE FROM planner_masterlist WHERE id = ?')->execute([$id]);

        return ['part_code' => (string) $r['part_code'], 'label' => $r['part_code'] . ' #' . $r['mold'] . ($r['extra'] !== '' ? ' ' . $r['extra'] : '')];
    }
}
