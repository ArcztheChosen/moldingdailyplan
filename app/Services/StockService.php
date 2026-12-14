<?php

declare(strict_types=1);

/**
 * The material stock of molding_resin (the resin system's own tables, same server), READ ONLY since 2026-12-04: the TC22
 * scanner keeps the stock, and our Scanner (which took a loaded sack OUT as BLEND_OUT) was deleted by the user. This class
 * reads the molding area for the Production stock pages (molding_pool for the kg, molding_movements for the movements and loads).
 */
final class StockService
{
    /** QR form letter => the masterlist balance column. */
    private const FORMS = ['V' => 'virgin_kg', 'M' => 'mixed_kg', 'R' => 'recycled_kg'];

    public const IN_PAGE = 10;

    /**
     * Production stock (option A3, the user 2026-12-04): the material in the molding area now = molding_resin.molding_pool, one row
     * per resin_id + form with its kg (the pool a TC22 LOAD lowers; the user 2026-12-07: molding_movements does not log every
     * change of it, so its newest balance_after was wrong). Read only. Materials at 0 kg in every form are left out.
     * @return list<array{id:int,name:string,type:string,V:float,R:float,M:float,total:float}> by name
     */
    public static function pools(): array
    {
        $rows = Database::connection()->query(
            'SELECT v.resin_id, v.form, v.kg, r.partcode AS name, r.type FROM ' . self::table('molding_pool') . ' v
             LEFT JOIN ' . self::table('masterlist') . ' r ON r.id = v.resin_id'
        )->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $id = (int) $r['resin_id'];
            $out[$id] ??= ['id' => $id, 'name' => (string) ($r['name'] ?? 'Material ' . $id), 'type' => (string) ($r['type'] ?? ''), 'V' => 0.0, 'R' => 0.0, 'M' => 0.0];
            $form = strtoupper((string) $r['form']);
            if (isset(self::FORMS[$form])) {
                $out[$id][$form] += (float) $r['kg'];
            }
        }
        foreach ($out as &$p) {
            $p['total'] = round($p['V'] + $p['R'] + $p['M'], 2);
        }
        unset($p);
        $out = array_values(array_filter($out, fn (array $p) => $p['V'] != 0.0 || $p['R'] != 0.0 || $p['M'] != 0.0));
        usort($out, fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));

        return $out;
    }

    /**
     * The molding area's movements of a shift, newest first (the Production stock side panel, 2026-12-04). Read only.
     * left = balance_after: the kg of that material + form right after the movement, as the TC22 recorded it.\n     * @return list<array{at:string,action:string,name:string,form:string,kg:float,left:float,sack:?string,machine:?string,by:?string,note:string}>
     */
    public static function movements(array $shift): array
    {
        [$start, $end] = Shift::bounds($shift);
        $stmt = Database::connection()->prepare(
            'SELECT v.resin_id, v.created_at, v.action, v.form, v.kg, v.balance_after, v.sack_no, v.machine_code, v.employee_name, v.note, r.partcode AS name
             FROM ' . self::table('molding_movements') . ' v LEFT JOIN ' . self::table('masterlist') . ' r ON r.id = v.resin_id
             WHERE v.created_at >= ? AND v.created_at < ? ORDER BY v.id DESC'
        );
        $stmt->execute([$start, $end]);
        $out = [];
        foreach ($stmt as $r) {
            $out[] = [
                'at' => (string) $r['created_at'], 'action' => (string) $r['action'], 'name' => (string) ($r['name'] ?? 'Material ' . $r['resin_id']),
                'form' => (string) $r['form'], 'kg' => (float) $r['kg'], 'left' => (float) $r['balance_after'], 'sack' => $r['sack_no'] === null ? null : (string) $r['sack_no'],
                'machine' => $r['machine_code'] === null ? null : (string) $r['machine_code'], 'by' => $r['employee_name'] === null ? null : (string) $r['employee_name'],
                'note' => (string) ($r['note'] ?? ''),
            ];
        }

        return $out;
    }

    /** "TRANSFER_IN" as people read it: "Transfer in". */
    public static function actionName(string $action): string
    {
        return ucfirst(strtolower(str_replace('_', ' ', $action)));
    }

    /**
     * Stock → History (the user, 2026-12-08): the movements of a date range (by the day written, not by shift), newest
     * first, narrowed by action, form, machine and a typed text. $pageNo null = every row (the Excel). Read only.
     * @param array{from:string,to:string,action:string,form:string,machine:string,q:string} $f
     * @return array{rows:list<array{at:string,action:string,name:string,form:string,kg:float,left:float,sack:?string,machine:?string,by:?string,note:string}>,total:int,page:int}
     */
    public static function history(array $f, ?int $pageNo): array
    {
        $where = [];
        $params = [];
        if ($f['from'] !== '') {
            $where[] = 'v.created_at >= ?';
            $params[] = $f['from'] . ' 00:00:00';
        }
        if ($f['to'] !== '') {
            $where[] = 'v.created_at <= ?';
            $params[] = $f['to'] . ' 23:59:59';
        }
        foreach (['action' => 'v.action', 'form' => 'v.form', 'machine' => 'v.machine_code'] as $key => $col) {
            if ($f[$key] !== '') {
                $where[] = "$col = ?";
                $params[] = $f[$key];
            }
        }
        if ($f['q'] !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $where[] = '(r.partcode LIKE ? OR v.sack_no LIKE ? OR v.employee_name LIKE ? OR v.note LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if ($f['line'] !== '' && $f['machine'] === '') { // a Line alone: every machine of it
            $codes = self::machineGroups()[$f['line']] ?? [];
            $where[] = $codes === [] ? '0' : 'v.machine_code IN (' . implode(',', array_fill(0, count($codes), '?')) . ')';
            array_push($params, ...$codes);
        }
        $from = ' FROM ' . self::table('molding_movements') . ' v LEFT JOIN ' . self::table('masterlist') . ' r ON r.id = v.resin_id'
            . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));

        $db = Database::connection();
        $stmt = $db->prepare('SELECT COUNT(*)' . $from);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();
        $limit = '';
        if ($pageNo !== null) {
            $pageNo = max(1, min($pageNo, (int) ceil($total / self::IN_PAGE)));
            $limit = ' LIMIT ' . self::IN_PAGE . ' OFFSET ' . ($pageNo - 1) * self::IN_PAGE;
        }
        $stmt = $db->prepare('SELECT v.resin_id, v.created_at, v.action, v.form, v.kg, v.balance_after, v.sack_no, v.machine_code, v.employee_name, v.note, r.partcode AS name' . $from . ' ORDER BY v.id DESC' . $limit);
        $stmt->execute($params);
        $rows = [];
        foreach ($stmt as $r) {
            $rows[] = [
                'at' => (string) $r['created_at'], 'action' => (string) $r['action'], 'name' => (string) ($r['name'] ?? 'Material ' . $r['resin_id']),
                'form' => (string) $r['form'], 'kg' => (float) $r['kg'], 'left' => (float) $r['balance_after'], 'sack' => $r['sack_no'] === null ? null : (string) $r['sack_no'],
                'machine' => $r['machine_code'] === null ? null : (string) $r['machine_code'], 'by' => $r['employee_name'] === null ? null : (string) $r['employee_name'],
                'note' => (string) ($r['note'] ?? ''),
            ];
        }

        return ['rows' => $rows, 'total' => $total, 'page' => $pageNo ?? 1];
    }

    /** The History dropdowns: the actions the movements hold, and every machine by line. @return array{0:list<string>,1:array<string,list<string>>} */
    public static function historyPicks(): array
    {
        $db = Database::connection();
        $table = self::table('molding_movements');
        $list = fn (string $col) => $db->query("SELECT DISTINCT $col FROM $table WHERE $col IS NOT NULL AND $col <> '' ORDER BY $col")->fetchAll(PDO::FETCH_COLUMN);

        return [$list('action'), self::machineGroups()];
    }

    /**
     * Every machine by line, for the Line + Machine filters (the user 2026-12-14: all machines, not only the moved ones),
     * plus the $seen codes the machines table lacks.
     * @param list<string> $seen
     * @return array<string,list<string>>
     */
    public static function machineGroups(array $seen = []): array
    {
        $codes = Database::connection()->query('SELECT code FROM ' . ScanService::machinesTable())->fetchAll(PDO::FETCH_COLUMN);
        $known = array_map('strtoupper', $codes);
        foreach ($seen as $code) {
            if (!in_array(strtoupper($code), $known, true)) {
                $codes[] = $code;
                $known[] = strtoupper($code);
            }
        }

        return self::byLine($codes);
    }
    /**
     * Machine codes grouped by their line, for the Machine dropdowns (the user 2026-12-14: "hindi makita yung Line"):
     * line name => codes, lines in order, codes in natural order; a code with no line goes under "Other".
     * @param list<string> $codes
     * @return array<string,list<string>>
     */
    public static function byLine(array $codes): array
    {
        $line = [];
        $groups = [];
        foreach (Database::connection()->query('SELECT m.code, l.name FROM ' . ScanService::machinesTable() . ' m JOIN production_lines l ON l.id = m.line_id ORDER BY l.id') as $r) {
            $line[strtoupper((string) $r['code'])] = (string) $r['name']; // production codes may differ in case (lesson 2026-11-24)
            $groups[(string) $r['name']] = [];
        }
        natcasesort($codes);
        foreach ($codes as $code) {
            $groups[$line[strtoupper((string) $code)] ?? 'Other'][] = (string) $code;
        }

        return array_filter($groups);
    }

    /**
     * What a movement does to the molding area stock (the user, 2026-12-08: the deductions must be seen): 1 adds (_IN),
     * -1 takes away (_OUT, LOAD), else (Adjust) from the "(15.00 → 250.00 kg)" of its note or a negative kg; 0 = not known.
     */
    public static function sign(string $action, string $note, float $kg): int
    {
        if (str_ends_with($action, '_IN')) {
            return 1;
        }
        if ($action === 'LOAD' || str_ends_with($action, '_OUT')) {
            return -1;
        }
        if (preg_match('/\\(([\\d.,-]+) → ([\\d.,-]+) kg\\)/u', $note, $m)) {
            return (float) str_replace(',', '', $m[2]) <=> (float) str_replace(',', '', $m[1]);
        }

        return $kg < 0 ? -1 : 0;
    }

    /**
     * What came in for one form (a pressed Virgin / Recycled / Mixed card, option A, 2026-12-08): every movement whose action ends
     * in _IN (TRANSFER_IN, MIX_IN), all dates, newest first, 10 a page. Read only.
     * @return array{rows:list<array{at:string,action:string,name:string,kg:float,sack:?string,by:?string,note:string}>,total:int,page:int}
     */
    public static function incoming(string $form, int $pageNo): array
    {
        $db = Database::connection();
        $where = ' WHERE v.form = ? AND RIGHT(v.action, 3) = \'_IN\'';
        $stmt = $db->prepare('SELECT COUNT(*) FROM ' . self::table('molding_movements') . ' v' . $where);
        $stmt->execute([$form]);
        $total = (int) $stmt->fetchColumn();
        $pageNo = max(1, min($pageNo, (int) ceil($total / self::IN_PAGE)));

        $stmt = $db->prepare(
            'SELECT v.resin_id, v.created_at AS at, v.action, v.kg, v.sack_no AS sack, v.employee_name AS `by`, v.note, r.partcode AS name
             FROM ' . self::table('molding_movements') . ' v LEFT JOIN ' . self::table('masterlist') . ' r ON r.id = v.resin_id' . $where
            . ' ORDER BY v.id DESC LIMIT ' . self::IN_PAGE . ' OFFSET ' . ($pageNo - 1) * self::IN_PAGE
        );
        $stmt->execute([$form]);
        $rows = array_map(fn (array $r) => ['name' => $r['name'] ?? 'Material ' . $r['resin_id'], 'kg' => (float) $r['kg']] + $r, $stmt->fetchAll());

        return ['rows' => $rows, 'total' => $total, 'page' => $pageNo];
    }

    /**
     * Stock → Loaded (option C3, the user 2026-12-04): every TC22 LOAD of a shift, newest first, with the machine's line.
     * twice = the sack has another LOAD in the shift: 'machines' (on another machine too) or 'again' (the same machine again). Read only.
     * @return list<array{at:string,line:string,machine:string,name:string,form:string,kg:float,sack:?string,by:?string,twice:?string}>
     */
    public static function loads(array $shift): array
    {
        [$start, $end] = Shift::bounds($shift);
        $stmt = Database::connection()->prepare(
            'SELECT v.resin_id, v.created_at, v.form, v.kg, v.sack_no, v.machine_code, v.employee_name, r.partcode AS name, l.name AS line
             FROM ' . self::table('molding_movements') . ' v LEFT JOIN ' . self::table('masterlist') . ' r ON r.id = v.resin_id
             LEFT JOIN ' . ScanService::machinesTable() . ' m ON m.code = v.machine_code COLLATE utf8mb4_unicode_ci
             LEFT JOIN production_lines l ON l.id = m.line_id
             WHERE v.action = \'LOAD\' AND v.created_at >= ? AND v.created_at < ? ORDER BY v.id DESC'
        );
        $stmt->execute([$start, $end]);
        $rows = $stmt->fetchAll();
        $bySack = []; // sack_no => [MACHINE => loads]
        foreach ($rows as $r) {
            if ($r['sack_no'] !== null) {
                $m = strtoupper((string) $r['machine_code']); // production codes may differ in case (lesson 2026-11-24)
                $bySack[$r['sack_no']][$m] = ($bySack[$r['sack_no']][$m] ?? 0) + 1;
            }
        }
        $out = [];
        foreach ($rows as $r) {
            $seen = $r['sack_no'] === null ? [] : $bySack[$r['sack_no']];
            $out[] = [
                'at' => (string) $r['created_at'], 'line' => (string) ($r['line'] ?? '—'), 'machine' => (string) ($r['machine_code'] ?? '—'),
                'name' => (string) ($r['name'] ?? 'Material ' . $r['resin_id']), 'form' => (string) $r['form'], 'kg' => (float) $r['kg'],
                'sack' => $r['sack_no'] === null ? null : (string) $r['sack_no'], 'by' => $r['employee_name'] === null ? null : (string) $r['employee_name'],
                'twice' => count($seen) > 1 ? 'machines' : (array_sum($seen) > 1 ? 'again' : null),
            ];
        }

        return $out;
    }

    /** A table of the resin database (the schema of ScanService::resinTable). */
    public static function table(string $name): string
    {
        return str_replace('`masterlist`', "`$name`", ScanService::resinTable());
    }
}
