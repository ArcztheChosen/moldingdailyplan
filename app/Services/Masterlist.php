<?php

declare(strict_types=1);

/**
 * The planner's own masterlist (the user, 2026-12-01; migration 027): one row per part + mold (+ ELASTOMER / SHAFT),
 * edited on Plan -> Masterlist. Feeds the Mats formula (cavity, PW, RW). Machines = Registered per part + mold (2026-12-03).
 * The Material links the part in molding_resin.part_resins (MasterlistRequests, 2026-12-04).
 */
final class Masterlist
{
    /** What the last added row created (its id and part_resins link): kept by MasterlistRequests for Undo. */
    public static ?array $added = null;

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
    public static function weights(bool $byExtra = false): ?array
    {
        try {
            $rows = Database::connection()->query('SELECT part_key, extra, mold, cavity, pw, rw FROM planner_masterlist WHERE cavity > 0 AND pw IS NOT NULL AND rw IS NOT NULL ORDER BY id')->fetchAll();
        } catch (PDOException) {
            return null;
        }
        $all = [];
        foreach ($rows as $r) {
            $byExtra ? $all[$r['part_key']][(string) $r['extra']][(int) $r['mold']] ??= [(int) $r['cavity'], (float) $r['pw'], (float) $r['rw']] : $all[$r['part_key']][(int) $r['mold']] ??= [(int) $r['cavity'], (float) $r['pw'], (float) $r['rw']];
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
        // Tonnage and Machine cycle time (migration 049, the user 2026-12-17): optional, for Conversion Monitoring
        [$tonnage, $cycle] = [$num('tonnage'), $num('cycle_time')];
        if ($tonnage === false || ($tonnage !== null && ($tonnage > 65535 || floor($tonnage) !== $tonnage)) || $cycle === false || ($cycle !== null && $cycle >= 10000)) {
            return 'Tonnage is a whole number; Cycle time is seconds (a number).';
        }
        if ($id === null && ($tonnage === null || $cycle === null)) { // a new part needs both; a listed one may be saved without them for now (the user 2026-12-17)
            return 'Type the Tonnage and the Cycle time of a new part.';
        }
        $machines = implode(', ', array_unique(preg_split('/[\s,;\/]+/', $text('machines', 600), -1, PREG_SPLIT_NO_EMPTY)));
        $db = Database::connection();
        self::$notice = null;
        self::$added = null;
        // The Material sets the part's link in molding_resin.part_resins (2026-12-04); a row saved with its Material untouched leaves it alone
        $material = $text('material', 150);
        $old = null;
        if ($id !== null) {
            $stmt = $db->prepare('SELECT part_key, material FROM planner_masterlist WHERE id = ?');
            $stmt->execute([$id]);
            $old = $stmt->fetch() ?: null;
        }
        $link = null; // [insert|apply|request, resin id, the resin now]
        if ($old === null || $old['part_key'] !== $key || $material !== (string) $old['material']) {
            [$link, $material, $error] = self::link($key, $material);
            if ($error !== null) {
                return $error;
            }
        }
        $row = [$code, $key, (int) ltrim($mold, '#'), strtoupper($text('extra', 20)), $text('part_name', 150), $material ?: null, $cavity === null ? null : (int) $cavity, $pw, $rw, $tonnage === null ? null : (int) $tonnage, $cycle === null ? null : round($cycle, 2), $machines, $userId];
        if ($id === null && !self::boss()) { // a planner's new part + mold waits for the super admin or a sub admin (the user, 2026-12-04: "button ng request")
            return self::requestAdd($row, $in, $link, $userId);
        }
        try {
            $db->beginTransaction(); // this row and its part_resins link, or neither
            if ($id === null) { // a new part + mold; one already listed is refused below (1062), never overwritten
                $db->prepare('INSERT INTO planner_masterlist (part_code, part_key, mold, extra, part_name, material, cavity, pw, rw, tonnage, cycle_time, machines, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($row);
                // read before the part_resins insert, which changes lastInsertId
                self::$added = ['row' => (int) $db->lastInsertId(), 'link' => $link[0] ?? null, 'new' => $link[1] ?? null, 'old' => $link[2] ?? null];
            } else {
                $db->prepare('UPDATE planner_masterlist SET part_code = ?, part_key = ?, mold = ?, extra = ?, part_name = ?, material = ?, cavity = ?, pw = ?, rw = ?, tonnage = ?, cycle_time = ?, machines = ?, updated_by = ? WHERE id = ?')->execute([...$row, $id]);
            }
            match ($link[0] ?? null) {
                'insert'  => MasterlistRequests::insert($code, $link[1]),
                'apply'   => MasterlistRequests::apply($key, $link[2], $link[1]),
                'request' => MasterlistRequests::request($key, $code, $row[4] ?: null, $link[2], $link[1], $userId),
                default   => null,
            };
            $db->commit();
        } catch (PDOException $e) {
            $db->rollBack();
            self::$notice = null;
            return match ($e->errorInfo[1] ?? 0) {
                1062 => "$code #" . $row[2] . ' is already in the masterlist. Search it and pick its row to change it.',
                1142 => 'Could not save: this system may not write molding_resin.part_resins (ask IT for INSERT and UPDATE on it).',
                default => 'Could not save. Run database/migrations/027_planner_masterlist.sql, 041_masterlist_requests.sql and 049_masterlist_tonnage_cycle_time.sql first.',
            };
        }

        return null;
    }

    /** What the last save did besides the row: [alert type, text] for the page, or null. */
    public static ?array $notice = null;

    /** The super admin and the sub admins of Admin add and change at once; anyone else sends a request (the user, 2026-12-04 and 2026-12-10). */
    public static function boss(): bool
    {
        return Auth::may('overall');
    }

    /** A planner's Add: checked like a save, then kept as a request (masterlist_requests, kind add) instead of written. */
    private static function requestAdd(array $row, array $in, ?array $link, int $userId): ?string
    {
        [$code, $key, $mold, $extra] = $row;
        $label = "$code #$mold" . ($extra !== '' ? " $extra" : '');
        $db = Database::connection();
        $stmt = $db->prepare('SELECT 1 FROM planner_masterlist WHERE part_key = ? AND mold = ? AND extra = ?');
        $stmt->execute([$key, $mold, $extra]);
        if ($stmt->fetchColumn() !== false) {
            self::$notice = null;
            return "$label is already in the masterlist. Search it and pick its row to change it.";
        }
        $typed = array_intersect_key($in, array_flip(['part_code', 'mold', 'extra', 'part_name', 'material', 'cavity', 'pw', 'rw', 'tonnage', 'cycle_time', 'machines']));
        try {
            if (!MasterlistRequests::requestAdd($key, $code, $row[4] ?: null, $mold, $extra, $typed, $link[1] ?? null, $userId)) {
                self::$notice = null;
                return "$label was requested already; it waits for IT Admin approval.";
            }
        } catch (PDOException) {
            self::$notice = null;
            return 'Could not send the request. Run database/migrations/041_masterlist_requests.sql first.';
        }
        self::$notice = ['warning', "Request sent: $label waits for IT Admin approval (Settings → Approvals). It is not in the masterlist or on the Plan until approved."];

        return null;
    }

    /**
     * The part_resins step of a save whose Material was typed or changed. @return array{0:?array, 1:string, 2:?string}
     * [link, the Material text to keep on the row, error]: insert = a part not linked yet; apply = a super / sub admin's
     * change; request = a planner's change, which waits (the row keeps the material it has now).
     */
    private static function link(string $key, string $material): array
    {
        $now = array_values(array_unique(array_column(MasterlistRequests::rowsOf($key), 'resin')));
        if ($material === '') {
            return $now === [] ? [null, '', 'Pick the Material: a part with no material is not on the Plan.'] : [null, count($now) === 1 ? MasterlistRequests::name($now[0]) : '', null];
        }
        $new = MasterlistRequests::resolve($material);
        if ($new === null) {
            return [null, $material, '"' . $material . '" is not in the material list. Pick one from the list; a new material is added by Logistics first.'];
        }
        $name = MasterlistRequests::name($new);
        if ($now === []) {
            self::$notice = ['success', "Saved. The part is linked to $name, so the Plan can pick it now."];
            return [['insert', $new], $name, null];
        }
        if (in_array($new, $now, true)) {
            return [null, $name, null];
        }
        if (count($now) > 1) {
            return [null, $material, 'This part takes ' . count($now) . ' materials (' . implode(' / ', array_map([MasterlistRequests::class, 'name'], $now)) . '); its material is not changed here.'];
        }
        if (self::boss()) {
            self::$notice = ['success', 'Saved. The material of every mold of this part is ' . $name . ' now.'];
            return [['apply', $new, $now[0]], $name, null];
        }
        self::$notice = ['warning', 'Saved. The material change to ' . $name . ' waits for IT Admin approval (Settings → Approvals); the part keeps ' . MasterlistRequests::name($now[0]) . ' until then.'];

        return [['request', $new, $now[0]], MasterlistRequests::name($now[0]), null];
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
