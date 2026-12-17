<?php

declare(strict_types=1);

/**
 * Plan -> Masterlist requests and the part's material in molding_resin.part_resins (part code -> resin id) (the user,
 * 2026-12-04). The super admin and sub admins add and change at once. Anyone else: a NEW part + mold is a request
 * (kind add: "fill up muna, then a button that sends the request"), and so is CHANGING the material of a part already
 * linked (kind material); both wait in masterlist_requests (migration 041) for Settings -> Approvals. An approved add
 * links its material when the part is not in part_resins yet, so it is on the Plan. New materials are never added to molding_resin.masterlist: its id is the
 * number on the sack QR. The only writes outside our database besides Lab Clear all (TestData::clearStock).
 */
final class MasterlistRequests
{
    private static function partResins(): string
    {
        return str_replace('`masterlist`', '`part_resins`', ScanService::resinTable());
    }

    /** The Material dropdown: label => resin id, by name. A name that two ids share gets " · id N" (look-alike ids are different materials). */
    public static function options(): array
    {
        $look = ScanService::resinLookups();
        $out = [];
        foreach ($look['byId'] as $id => $name) {
            $out[count($look['byName'][ScanService::norm($name)] ?? []) > 1 ? "$name · id $id" : $name] = $id;
        }
        uksort($out, 'strnatcasecmp');

        return $out;
    }

    /** A typed or picked material -> its resin id; null when it is not one material of molding_resin.masterlist. */
    public static function resolve(string $text): ?int
    {
        $look = ScanService::resinLookups();
        if (preg_match('/·\s*id\s*(\d+)\s*$/u', $text, $m)) {
            return isset($look['byId'][(int) $m[1]]) ? (int) $m[1] : null;
        }
        $ids = $look['byName'][ScanService::norm($text)] ?? [];

        return count($ids) === 1 ? $ids[0] : null;
    }

    public static function name(int $resinId): string
    {
        return ScanService::resinLookups()['byId'][$resinId] ?? "id $resinId";
    }

    /** The part's rows in part_resins: list of [id, resin_id]. shortcut: reads every row (581) and matches in PHP, as part codes are kept with and without dashes. */
    public static function rowsOf(string $partKey): array
    {
        $rows = [];
        foreach (Database::connection()->query('SELECT id, partcode, resin_id FROM ' . self::partResins()) as $r) {
            if (ScanService::normPart((string) $r['partcode']) === $partKey) {
                $rows[] = ['id' => (int) $r['id'], 'resin' => (int) $r['resin_id']];
            }
        }

        return $rows;
    }

    /** A new part's link (inside the caller's transaction). */
    public static function insert(string $partCode, int $resinId): void
    {
        Database::connection()->prepare('INSERT INTO ' . self::partResins() . ' (partcode, resin_id) VALUES (?, ?)')->execute([$partCode, $resinId]);
    }

    /** Writes a change: part_resins old -> new, and the Material text of every mold of the part. @return bool false when the part no longer has the old material */
    public static function apply(string $partKey, int $old, int $new): bool
    {
        $ids = array_column(array_filter(self::rowsOf($partKey), fn (array $r) => $r['resin'] === $old), 'id');
        if ($ids === []) {
            return false;
        }
        $db = Database::connection();
        $db->prepare('UPDATE ' . self::partResins() . ' SET resin_id = ? WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')')->execute([$new]);
        $db->prepare('UPDATE planner_masterlist SET material = ? WHERE part_key = ?')->execute([self::name($new), $partKey]);

        return true;
    }

    /** A planner's material change waits for the super admin or a sub admin; a newer one for the same part replaces the one still waiting. */
    public static function request(string $partKey, string $partCode, ?string $partName, int $old, int $new, int $userId): void
    {
        $db = Database::connection();
        $stmt = $db->prepare("SELECT id FROM masterlist_requests WHERE kind = 'material' AND part_key = ? AND status = 'pending' LIMIT 1");
        $stmt->execute([$partKey]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            $db->prepare('UPDATE masterlist_requests SET part_code = ?, part_name = ?, old_resin_id = ?, new_resin_id = ?, requested_by = ?, requested_at = CURRENT_TIMESTAMP WHERE id = ?')
                ->execute([$partCode, $partName, $old, $new, $userId, $id]);
        } else {
            $db->prepare("INSERT INTO masterlist_requests (kind, part_key, part_code, part_name, old_resin_id, new_resin_id, requested_by) VALUES ('material', ?, ?, ?, ?, ?, ?)")
                ->execute([$partKey, $partCode, $partName, $old, $new, $userId]);
        }
    }

    /** A planner's new part + mold (the user, 2026-12-04: fill it in, then Send request). @return bool false when the same part + mold already waits */
    public static function requestAdd(string $partKey, string $partCode, ?string $partName, int $mold, string $extra, array $typed, ?int $resinId, int $userId): bool
    {
        $db = Database::connection();
        $stmt = $db->prepare("SELECT 1 FROM masterlist_requests WHERE kind = 'add' AND status = 'pending' AND part_key = ? AND mold = ? AND extra = ?");
        $stmt->execute([$partKey, $mold, $extra]);
        if ($stmt->fetchColumn() !== false) {
            return false;
        }
        $db->prepare("INSERT INTO masterlist_requests (kind, part_key, part_code, part_name, mold, extra, data, new_resin_id, requested_by) VALUES ('add', ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$partKey, $partCode, $partName, $mold, $extra, json_encode($typed, JSON_UNESCAPED_UNICODE), $resinId, $userId]);

        return true;
    }

    /**
     * Approve or reject one waiting request (super admin / sub admin). Approve 'material' writes part_resins old -> new;
     * approve 'add' saves the typed row as the approver (Masterlist::save checks it again: a part + mold added meanwhile,
     * or a material gone from the list, is refused and the request stays waiting).
     * @return string|null a Settings message key, or the save's error text, when nothing changed
     */
    public static function decide(int $id, string $status, int $userId): ?string
    {
        $db = Database::connection();
        $stmt = $db->prepare("SELECT * FROM masterlist_requests WHERE id = ? AND status = 'pending'");
        $stmt->execute([$id]);
        $c = $stmt->fetch();
        if ($c === false) {
            return 'material_decided';
        }
        if ($status === 'approved' && $c['kind'] === 'add') {
            // shortcut: the row is saved (its own transaction), then the request is marked; a failure in between leaves it waiting, and a second Approve is refused as "already in the masterlist"
            $error = Masterlist::save(null, (array) json_decode((string) $c['data'], true), $userId);
            if ($error !== null) {
                return $error;
            }
            $db->prepare('UPDATE masterlist_requests SET status = ?, decided_by = ?, decided_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$status, $userId, $id]);
            if (array_key_exists('snapshot', $c)) { // migration 048
                $db->prepare('UPDATE masterlist_requests SET snapshot = ? WHERE id = ?')->execute([json_encode(Masterlist::$added), $id]);
            }

            return null;
        }
        $db->beginTransaction();
        try {
            if ($status === 'approved' && !self::apply((string) $c['part_key'], (int) $c['old_resin_id'], (int) $c['new_resin_id'])) {
                $db->rollBack();
                return 'material_gone'; // the part no longer has the old material
            }
            $db->prepare('UPDATE masterlist_requests SET status = ?, decided_by = ?, decided_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$status, $userId, $id]);
            $db->commit();
        } catch (PDOException $e) {
            $db->rollBack();
            throw $e;
        }

        return null;
    }

    /**
     * Takes back one approved request (the user, 2026-12-17; migration 048). 'material': the part gets its old material again.
     * 'add': removes the row Approve created and what it did to part_resins (needs the app's DB user to have DELETE there when
     * the part was new). decided_by / decided_at become the one who undid it.
     * @return string|null a Settings message key when nothing changed
     */
    public static function undo(int $id, int $userId): ?string
    {
        $db = Database::connection();
        $stmt = $db->prepare("SELECT * FROM masterlist_requests WHERE id = ? AND status = 'approved'");
        $stmt->execute([$id]);
        $c = $stmt->fetch();
        if ($c === false) {
            return 'material_decided';
        }
        if (!array_key_exists('snapshot', $c)) {
            return 'undo_not_ready'; // without 048 the status 'undone' cannot be saved
        }
        $key = (string) $c['part_key'];
        $db->beginTransaction();
        try {
            $error = $c['kind'] === 'add'
                ? self::undoAdd($c)
                : (self::apply($key, (int) $c['new_resin_id'], (int) $c['old_resin_id']) ? null : 'undo_changed');
            if ($error !== null) {
                $db->rollBack();
                return $error;
            }
            $db->prepare("UPDATE masterlist_requests SET status = 'undone', decided_by = ?, decided_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$userId, $id]);
            $db->commit();
        } catch (PDOException $e) {
            $db->rollBack();
            if (($e->errorInfo[1] ?? 0) === 1142) {
                return 'undo_grant';
            }
            throw $e;
        }

        return null;
    }

    private static function undoAdd(array $c): ?string
    {
        $s = json_decode((string) $c['snapshot'], true);
        if (!is_array($s)) {
            return 'undo_old';
        }
        $db = Database::connection();
        $key = (string) $c['part_key'];
        $stmt = $db->prepare('DELETE FROM planner_masterlist WHERE id = ? AND part_key = ? AND mold = ? AND extra = ?');
        $stmt->execute([(int) $s['row'], $key, (int) $c['mold'], (string) $c['extra']]);
        if ($stmt->rowCount() === 0) {
            return 'undo_gone';
        }
        if ($s['link'] === 'apply') {
            return self::apply($key, (int) $s['new'], (int) $s['old']) ? null : 'undo_changed';
        }
        if ($s['link'] === 'insert') { // the link is per part: it stays while another mold of the part is listed
            $left = $db->prepare('SELECT COUNT(*) FROM planner_masterlist WHERE part_key = ?');
            $left->execute([$key]);
            $ids = array_column(array_filter(self::rowsOf($key), fn (array $r) => $r['resin'] === (int) $s['new']), 'id');
            if ((int) $left->fetchColumn() === 0 && $ids !== []) {
                $db->exec('DELETE FROM ' . self::partResins() . ' WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')');
            }
        }

        return null;
    }

    /** The material a New part request changes (or changed) on a part already linked: [old id, new id], else null. */
    public static function addChange(array $c, array $data): ?array
    {
        if ($c['status'] !== 'pending') {
            $s = json_decode((string) ($c['snapshot'] ?? ''), true);
            return is_array($s) && $s['link'] === 'apply' ? [(int) $s['old'], (int) $s['new']] : null;
        }
        $now = array_values(array_unique(array_column(self::rowsOf((string) $c['part_key']), 'resin')));
        $new = self::resolve(trim((string) ($data['material'] ?? '')));

        return count($now) === 1 && $new !== null && $new !== $now[0] ? [$now[0], $new] : null;
    }

    /**
     * What would go wrong or needs a look if a waiting New part request were approved now (the user 2026-12-10: "need natin
     * makita if magkaka problem"), read only, with the same checks as Masterlist::save: 'error' = Approve is refused,
     * 'warning' = it adds, but look first.
     * @return list<array{0:string,1:string}> [level, text]
     */
    public static function addProblems(array $d): array
    {
        $out = [];
        [$code, $codeMold] = array_map('trim', explode('#', trim((string) ($d['part_code'] ?? '')), 2)) + [1 => ''];
        $key = ScanService::normPart($code);
        $mold = (int) ltrim(trim((string) ($d['mold'] ?? '')) !== '' ? trim((string) $d['mold']) : $codeMold, '#');
        $extra = strtoupper(trim((string) ($d['extra'] ?? '')));
        $stmt = Database::connection()->prepare('SELECT 1 FROM planner_masterlist WHERE part_key = ? AND mold = ? AND extra = ?');
        $stmt->execute([$key, $mold, $extra]);
        if ($stmt->fetchColumn()) {
            $out[] = ['error', "Already in the masterlist ($code #$mold" . ($extra !== '' ? " $extra" : '') . ')'];
        }
        $now = array_values(array_unique(array_column(self::rowsOf($key), 'resin')));
        $material = trim((string) ($d['material'] ?? ''));
        $new = $material === '' ? null : self::resolve($material);
        if ($material === '' && $now === []) {
            $out[] = ['error', 'No material: the part would not be on the Plan'];
        } elseif ($material !== '' && $new === null) {
            $out[] = ['error', "\"$material\" is not in the material list"];
        } elseif ($new !== null && $now !== [] && !in_array($new, $now, true)) {
            $out[] = count($now) > 1
                ? ['error', 'The part takes ' . count($now) . ' materials; its material cannot change here']
                : ['warning', 'Changes the material of every mold of this part: ' . self::name($now[0]) . ' → ' . self::name($new)];
        }
        if (trim((string) ($d['machines'] ?? '')) === '') {
            $out[] = ['warning', 'No machines: every run of it will be 4M'];
        }
        $missing = array_keys(array_filter(['Cavity' => $d['cavity'] ?? '', 'PW' => $d['pw'] ?? '', 'RW' => $d['rw'] ?? ''], fn ($v) => trim((string) $v) === ''));
        if ($missing) {
            $out[] = ['warning', implode(', ', $missing) . ' empty'];
        }

        return $out;
    }

    /**
     * Settings -> Approvals: page 1 = every waiting request + the latest 10 decided; a later page = the next 10 decided
     * (loaded as the list is scrolled, the user 2026-12-17). Empty when migration 041 is not run.
     * @return array{rows:list<array>, decided:int}
     */
    public static function forSettings(int $page = 1): array
    {
        $sql = 'SELECT c.*, u.full_name AS requested_name, d.full_name AS decided_name FROM masterlist_requests c
                LEFT JOIN users u ON u.id = c.requested_by LEFT JOIN users d ON d.id = c.decided_by WHERE ';
        try {
            $db = Database::connection();
            $waiting = $page > 1 ? [] : $db->query($sql . "c.status = 'pending' ORDER BY c.requested_at DESC, c.id DESC")->fetchAll();
            $decided = $db->query($sql . "c.status <> 'pending' ORDER BY c.decided_at DESC, c.id DESC LIMIT 10 OFFSET " . (max(1, $page) - 1) * 10)->fetchAll();

            return ['rows' => [...$waiting, ...$decided], 'decided' => (int) $db->query("SELECT COUNT(*) FROM masterlist_requests WHERE status <> 'pending'")->fetchColumn()];
        } catch (PDOException) {
            return ['rows' => [], 'decided' => 0];
        }
    }

    public static function pendingCount(): int
    {
        try {
            return (int) Database::connection()->query("SELECT COUNT(*) FROM masterlist_requests WHERE status = 'pending'")->fetchColumn();
        } catch (PDOException) {
            return 0;
        }
    }

    /** The material changes still waiting, by part key (the Masterlist marks those rows). */
    public static function pendingByPart(): array
    {
        try {
            $out = [];
            foreach (Database::connection()->query("SELECT part_key, new_resin_id FROM masterlist_requests WHERE kind = 'material' AND status = 'pending'") as $r) {
                $out[(string) $r['part_key']] = self::name((int) $r['new_resin_id']);
            }

            return $out;
        } catch (PDOException) {
            return [];
        }
    }

    /** The new parts still waiting (shown grayed at the top of the Masterlist, not editable). */
    public static function pendingAdds(): array
    {
        try {
            return Database::connection()->query(
                "SELECT c.part_code, c.part_name, c.mold, c.extra, c.data, c.requested_at, u.full_name AS requested_name FROM masterlist_requests c
                 LEFT JOIN users u ON u.id = c.requested_by WHERE c.kind = 'add' AND c.status = 'pending' ORDER BY c.requested_at"
            )->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }
}
