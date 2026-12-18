<?php

declare(strict_types=1);

/**
 * Settings -> Data (super admin, layout A, the user 2026-12-08): every table the system reads, in one place. Only the
 * columns listed here are ever read or written, so a login (employee_id) or a password never reaches the page. A row of
 * ANY table can be changed (the user chose that, 2026-12-08), straight in the table with no change log; the key columns
 * and the FIXED ones cannot. Adding a row: machines only. Nothing is deleted.
 */
final class DataBrowser
{
    public const PER_PAGE = 10;
    public const GROUPS = ['edit' => 'Setup', 'page' => 'Also on its own page', 'view' => 'Records and other systems'];

    private const KEYS = ['pool' => ['resin_id', 'form'], 'settings' => ['name']]; // every other table: id
    // columns the system finds other things by (a code, or a name kept beside an id that is not shown): changed on their own page
    private const FIXED = [
        'machines'  => ['code'],
        'plans'     => ['machine_code', 'part_code', 'material'],
        'parts'     => ['material'], // the Masterlist also writes part_resins
        'approvals' => ['machine_code', 'part_code'],
        'requests'  => ['part_code'],
    ];

    // key => [label, group, schema, table, [column => [heading, lookup?]], default sort, direction, pick columns, own page]
    // schema: null = the app's database, else a key of Config/database.php
    private const TABLES = [
        'machines' => ['Machines', 'edit', 'machines_schema', 'machines',
            ['code' => ['Code'], 'line_id' => ['Line', 'lines'], 'sort_order' => ['Order'], 'is_active' => ['Active', 'yesno']], 'line_id', 'asc', ['line_id', 'is_active']],

        'plans' => ['Plan runs', 'page', null, 'plan_items',
            ['plan_date' => ['Date'], 'shift' => ['Shift'], 'machine_code' => ['Machine'], 'part_code' => ['Part Code'], 'mold' => ['Mold'], 'material' => ['Material'], 'target' => ['Target'], 'status' => ['Status']], 'plan_date', 'desc', ['shift', 'status'], 'planner'],
        'parts' => ['Part list', 'page', null, 'planner_masterlist',
            ['part_code' => ['Part Code'], 'mold' => ['Mold'], 'part_name' => ['Part name'], 'material' => ['Material'], 'cavity' => ['Cavity'], 'pw' => ['PW'], 'rw' => ['RW'], 'tonnage' => ['Tonnage'], 'cycle_time' => ['Cycle time'], 'machines' => ['Machines']], 'part_code', 'asc', [], 'planner/masterlist'],
        'part_materials' => ['Part materials', 'page', 'resin_schema', 'part_resins',
            ['partcode' => ['Part Code'], 'resin_id' => ['Material', 'materials']], 'partcode', 'asc', [], 'planner/masterlist'],
        'users' => ['Users', 'page', null, 'users',
            ['full_name' => ['Name'], 'role' => ['Role'], 'is_active' => ['Active', 'yesno']], 'full_name', 'asc', ['role', 'is_active'], 'settings?tab=users'],
        'approvals' => ['Part approvals', 'page', null, 'part_approvals',
            ['machine_code' => ['Machine'], 'part_code' => ['Part Code'], 'part_name' => ['Part name'], 'status' => ['Status'], 'requested_by' => ['Requested by', 'users'], 'requested_at' => ['Requested'], 'decided_by' => ['Decided by', 'users']], 'requested_at', 'desc', ['status'], 'settings?tab=approvals'],
        'requests' => ['Masterlist requests', 'page', null, 'masterlist_requests',
            ['kind' => ['Kind'], 'part_code' => ['Part Code'], 'part_name' => ['Part name'], 'new_resin_id' => ['New material', 'materials'], 'status' => ['Status'], 'requested_by' => ['Requested by', 'users'], 'requested_at' => ['Requested']], 'requested_at', 'desc', ['kind', 'status'], 'settings?tab=approvals'],
        'notes' => ['Plan notes', 'page', null, 'plan_notes',
            ['plan_date' => ['Date'], 'shift' => ['Shift'], 'line' => ['Line'], 'text' => ['Note'], 'updated_by' => ['By', 'users']], 'plan_date', 'desc', ['shift'], 'planner/notes'],

        'lines' => ['Lines', 'view', null, 'production_lines', ['id' => ['No.'], 'name' => ['Name']], 'id', 'asc', []],
        'materials' => ['Materials', 'view', 'resin_schema', 'masterlist',
            ['id' => ['No.'], 'partcode' => ['Material'], 'type' => ['Type'], 'weight' => ['Sack kg'], 'virgin_kg' => ['Virgin kg'], 'recycled_kg' => ['Recycled kg'], 'mixed_kg' => ['Mixed kg']], 'partcode', 'asc', ['type']],
        'pool' => ['Production stock', 'view', 'resin_schema', 'molding_pool',
            ['resin_id' => ['Material', 'materials'], 'form' => ['Form', 'forms'], 'kg' => ['Kg'], 'updated_at' => ['Updated']], 'updated_at', 'desc', ['form']],
        'movements' => ['Movements', 'view', 'resin_schema', 'molding_movements',
            ['created_at' => ['Time'], 'action' => ['Action'], 'resin_id' => ['Material', 'materials'], 'form' => ['Form', 'forms'], 'kg' => ['Kg'], 'balance_after' => ['Stock after'], 'sack_no' => ['Sack'], 'machine_code' => ['Machine'], 'employee_name' => ['By']], 'created_at', 'desc', ['action', 'form']],
        'scans' => ['Scan logs', 'view', null, 'scan_logs',
            ['scanned_at' => ['Time'], 'machine_id' => ['Machine', 'machines'], 'part_code' => ['Part Code'], 'mold' => ['Mold'], 'material_id' => ['Material', 'materials'], 'result' => ['Result'], 'sack_no' => ['Sack'], 'kg' => ['Kg'], 'user_id' => ['By', 'users']], 'scanned_at', 'desc', ['result']],
        'boxes' => ['Box scans', 'view', 'parts_schema', 'box_scans',
            ['scanned_at' => ['Time'], 'machine_id' => ['Machine'], 'partcode' => ['Part Code'], 'partname' => ['Part name'], 'mold_number' => ['Mold'], 'quantity' => ['Qty'], 'box_number' => ['Box'], 'lot_number' => ['Lot'], 'shift_type' => ['Shift'], 'operator_name' => ['Operator'], 'status' => ['Status']], 'scanned_at', 'desc', ['shift_type', 'status']],
        'part_names' => ['Part names (monitoring)', 'view', 'parts_schema', 'molding_masterlist',
            ['partcode' => ['Part Code'], 'partname' => ['Part name'], 'material' => ['Material']], 'partcode', 'asc', []],
        'settings' => ['App settings', 'view', null, 'app_settings',
            ['name' => ['Name'], 'value' => ['Value'], 'updated_by' => ['By', 'users'], 'updated_at' => ['Updated']], 'name', 'asc', []],
    ];

    /** key => [label, group], in the list's order. */
    public static function menu(): array
    {
        return array_map(fn (array $t) => [$t[0], $t[1]], self::TABLES);
    }

    /**
     * One table, searched, filtered, sorted, 10 rows a page. Unknown keys and columns from the URL are ignored.
     * @param array{t?:mixed, q?:mixed, sort?:mixed, dir?:mixed, f?:mixed, page?:mixed} $in
     */
    public static function view(array $in): array
    {
        $key = is_string($in['t'] ?? null) && isset(self::TABLES[$in['t']]) ? $in['t'] : 'machines';
        [$label, $group, $schema, $table, $columns, $sort, $dir, $picks] = self::TABLES[$key];
        $asked = is_string($in['sort'] ?? null) && isset($columns[$in['sort']]) ? $in['sort'] : null;
        $sort = $asked ?? $sort;
        $dir = $asked === null ? $dir : (($in['dir'] ?? '') === 'desc' ? 'desc' : 'asc');
        $q = mb_substr(trim(is_string($in['q'] ?? null) ? $in['q'] : ''), 0, 60);
        $filters = [];
        foreach (is_array($in['f'] ?? null) ? $in['f'] : [] as $col => $value) {
            if (in_array($col, $picks, true) && is_string($value) && $value !== '') {
                $filters[$col] = $value;
            }
        }
        $out = [
            'key' => $key, 'label' => $label, 'group' => $group, 'source' => $table, 'page' => self::TABLES[$key][8] ?? null,
            'columns' => $columns, 'keys' => self::keys($key), 'editable' => self::editable($key), 'choices' => [], 'sort' => $asked, 'dir' => $dir, 'q' => $q, 'filters' => $filters,
            'rows' => [], 'total' => 0, 'pageNo' => 1, 'options' => [], 'lookups' => [], 'error' => null,
        ];

        try {
            $db = Database::connection();
            $from = self::qualified($schema, $table);
            $out['source'] = ($schema === null ? $db->query('SELECT DATABASE()')->fetchColumn() : self::config()[$schema]) . '.' . $table;
            foreach ($columns as $col => $c) {
                $out['lookups'][$col] = isset($c[1]) ? self::lookup($c[1]) : null;
            }

            $where = [];
            $params = [];
            if ($q !== '') {
                // the typed text in any column, or in the name an id stands for (a person, a material, a machine)
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $any = [];
                foreach ($columns as $col => $c) {
                    $ids = $out['lookups'][$col] === null ? [] : array_keys(array_filter($out['lookups'][$col], fn ($name) => mb_stripos((string) $name, $q) !== false));
                    if ($ids !== []) {
                        $any[] = "`$col` IN (" . implode(',', array_fill(0, count($ids), '?')) . ')';
                        array_push($params, ...$ids);
                    }
                    $any[] = "CAST(`$col` AS CHAR) LIKE ?";
                    $params[] = $like;
                }
                $where[] = '(' . implode(' OR ', $any) . ')';
            }
            foreach ($filters as $col => $value) {
                $where[] = "`$col` = ?";
                $params[] = $value;
            }
            $sql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

            $count = $db->prepare("SELECT COUNT(*) FROM $from$sql");
            $count->execute($params);
            $out['total'] = (int) $count->fetchColumn();
            $out['pageNo'] = max(1, min((int) (is_scalar($in['page'] ?? null) ? $in['page'] : 1), (int) ceil($out['total'] / self::PER_PAGE)));

            $select = array_merge(array_keys($columns), self::keys($key));
            $tie = ($key === 'machines' ? ', `sort_order`' : '') . ', `' . implode('`, `', self::keys($key)) . '`';
            $out['choices'] = self::choices($key)[0];
            $stmt = $db->prepare('SELECT `' . implode('`, `', array_unique($select)) . "` FROM $from$sql ORDER BY `$sort` $dir$tie LIMIT " . self::PER_PAGE . ' OFFSET ' . ($out['pageNo'] - 1) * self::PER_PAGE);
            $stmt->execute($params);
            $out['rows'] = $stmt->fetchAll();

            foreach ($picks as $col) {
                $values = $db->query("SELECT DISTINCT `$col` FROM $from WHERE `$col` IS NOT NULL ORDER BY `$col` LIMIT 40")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($values as $v) {
                    $out['options'][$col][(string) $v] = (string) ($out['lookups'][$col][$v] ?? $v);
                }
            }
        } catch (PDOException) {
            $out['error'] = 'This table cannot be read here: it is missing, a migration was not run, or the database user has no SELECT on it.';
        }

        return $out;
    }

    /** The key columns of a table: they say which row, and are never changed. */
    public static function keys(string $key): array
    {
        return self::KEYS[$key] ?? ['id'];
    }

    /** The columns of a table that may be changed here. */
    public static function editable(string $key): array
    {
        return array_values(array_diff(array_keys(self::TABLES[$key][4]), self::keys($key), self::FIXED[$key] ?? []));
    }

    /** What a row is called in the URL: its key values, joined. */
    public static function rowId(array $row, array $keys): string
    {
        return implode('|', array_map(fn (string $k) => (string) $row[$k], $keys));
    }

    /**
     * What a form changes: only a column whose posted text differs from the one the form was opened with.
     * @param array<string, array> $choices column => the values it may take (a name list or a database enum)
     * @param list<string> $nullable columns where an emptied box means "no value"
     * @return array{0: array<string, array{0:?string, 1:string}>, 1: ?string} [column => [new, old]], error
     */
    public static function changes(array $editable, array $posted, array $was, array $choices, array $nullable): array
    {
        $set = [];
        foreach ($editable as $col) {
            if (!is_string($posted[$col] ?? null) || !is_string($was[$col] ?? null)) {
                continue;
            }
            $new = str_replace("\r\n", "\n", $posted[$col]);
            $old = str_replace("\r\n", "\n", $was[$col]);
            if ($new === $old) {
                continue;
            }
            if ($new !== '' && isset($choices[$col]) && !isset($choices[$col][$new])) {
                return [[], "Pick $col from the list."];
            }
            $set[$col] = [$new === '' && in_array($col, $nullable, true) ? null : $new, $old];
        }

        return [$set, null];
    }

    /**
     * The UPDATE of one row. The old values are part of the WHERE, so a value that something else (the TC22 scanner,
     * another page) changed while the form was open is not overwritten.
     * @return array{0:string, 1:list<?string>, 2:string, 3:list<?string>} [update, its values, the WHERE alone, its values]
     */
    public static function updateSql(string $table, array $set, array $keys): array
    {
        $where = [];
        $params = [];
        foreach ($keys as $col => $value) {
            $where[] = "`$col` = ?";
            $params[] = $value;
        }
        foreach ($set as $col => [, $old]) {
            if ($old === '') {
                $where[] = "IFNULL(`$col`, '') = ''";
            } else {
                $where[] = "`$col` <=> ?";
                $params[] = $old;
            }
        }
        $where = implode(' AND ', $where);
        $assign = implode(', ', array_map(fn (string $col) => "`$col` = ?", array_keys($set)));

        return ["UPDATE $table SET $assign WHERE $where", [...array_column(array_values($set), 0), ...$params], $where, $params];
    }

    /** Changes one row of any table. @return string|null an error for the page, or null when saved (or nothing changed) */
    public static function saveRow(string $key, string $rowId, array $posted, array $was, int $userId): ?string
    {
        if (!isset(self::TABLES[$key])) {
            return 'Unknown table.';
        }
        $keys = self::keys($key);
        $values = explode('|', $rowId, count($keys));
        if (count($values) !== count($keys)) {
            return 'Unknown row.';
        }
        try {
            [$choices, $nullable] = self::choices($key);
            [$set, $error] = self::changes(self::editable($key), $posted, $was, $choices, $nullable);
            if ($error !== null || $set === []) {
                return $error;
            }
            if ($key === 'users' && (int) $values[0] === $userId && (isset($set['role']) || isset($set['is_active']))) {
                return 'You cannot change your own role or turn yourself off.';
            }
            if ($key === 'parts' && isset($set['part_code'])) { // the part is found by this form of its code
                $set['part_key'] = [ScanService::normPart((string) $set['part_code'][0]), ScanService::normPart($set['part_code'][1])];
            }
            [, , $schema, $table] = self::TABLES[$key];
            $table = self::qualified($schema, $table);
            [$sql, $params, $where, $whereParams] = self::updateSql($table, $set, array_combine($keys, $values));
            $db = Database::connection();
            $db->exec("SET SESSION sql_mode = CONCAT(@@sql_mode, ',STRICT_ALL_TABLES')"); // a wrong value is refused, never cut or turned into 0
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            if ($stmt->rowCount() === 0) {
                // 0 rows: the row moved on, or the new text means the same value ("5" for 5.00)
                $still = $db->prepare("SELECT 1 FROM $table WHERE $where");
                $still->execute($whereParams);
                if ($still->fetchColumn() === false) {
                    return 'Not saved: this row changed or was removed while you were editing. Reload and try again.';
                }
            }
        } catch (PDOException $e) {
            return match ($e->errorInfo[1] ?? 0) {
                1062 => 'Not saved: another row already has that value.',
                1142, 1143 => 'Not saved: the database user may not write this table (ask IT for UPDATE on it).',
                default => 'Not saved: ' . ($e->errorInfo[2] ?? 'the database refused it.'),
            };
        }

        return null;
    }

    /** Adds one machine. The code is typed only here: movements, box scans and the part list find a machine by it. */
    public static function addMachine(array $in): ?string
    {
        $code = trim(is_string($in['code'] ?? null) ? $in['code'] : '');
        $line = (int) ($in['line_id'] ?? 0);
        $order = filter_var($in['sort_order'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 65535]]);
        if (!preg_match('/^[A-Za-z0-9 ._-]{1,30}$/', $code)) {
            return 'Type a machine code (up to 30 letters and numbers).';
        }
        if (!isset(self::lookup('lines')[$line])) {
            return 'Pick a line.';
        }
        if ($order === false) {
            return 'Order is a whole number, 0 or more.';
        }
        try {
            Database::connection()->prepare('INSERT INTO ' . ScanService::machinesTable() . ' (line_id, code, sort_order, is_active) VALUES (?, ?, ?, ?)')
                ->execute([$line, $code, $order, ($in['is_active'] ?? '') === '1' ? 1 : 0]);
        } catch (PDOException $e) {
            return match ($e->errorInfo[1] ?? 0) {
                1062 => "$code is already a machine.",
                1142 => 'Not saved: the database user may not write the machines table (ask IT for INSERT on it).',
                default => 'Not saved.',
            };
        }

        return null;
    }

    /** The No. a new material gets unless another is typed (the table has no auto number): the highest + 1. */
    public static function nextMaterialId(): int
    {
        return 1 + (int) Database::connection()->query('SELECT MAX(id) FROM ' . self::qualified('resin_schema', 'masterlist'))->fetchColumn();
    }

    /**
     * Adds one material to molding_resin.masterlist (the user 2026-12-10: "need natin sa system yun"); the Plan and the
     * Masterlist read that table live, so it shows there at once. The No. is the number on the sack QR.
     */
    public static function addMaterial(array $in): ?string
    {
        $text = fn (string $k) => trim(is_string($in[$k] ?? null) ? $in[$k] : '');
        $id = filter_var($text('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = preg_replace('/\s+/', ' ', $text('partcode'));
        $type = strtoupper($text('type'));
        $kg = [];
        foreach (['weight', 'virgin_kg', 'recycled_kg', 'mixed_kg'] as $k) {
            $v = $text($k) === '' && $k !== 'weight' ? '0' : $text($k);
            $kg[$k] = is_numeric($v) && (float) $v >= 0 && (float) $v < 1e9 ? round((float) $v, 2) : null;
        }
        if ($id === false) {
            return 'No. is a whole number, 1 or more (the number on the sack QR).';
        }
        if ($name === '' || mb_strlen($name) > 100) {
            return 'Type the material name (up to 100 letters).';
        }
        if ($type === '' || mb_strlen($type) > 20) {
            return 'Type the material type, like PP or ABS (up to 20 letters).';
        }
        if ($kg['weight'] === null || $kg['weight'] <= 0) {
            return 'Sack kg is the kg of one sack, more than 0.';
        }
        if (in_array(null, $kg, true)) {
            return 'Virgin, Recycled and Mixed kg are numbers, 0 or more.';
        }
        try {
            Database::connection()->prepare('INSERT INTO ' . self::qualified('resin_schema', 'masterlist') . ' (id, type, partcode, weight, virgin_kg, recycled_kg, mixed_kg) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$id, $type, $name, $kg['weight'], $kg['virgin_kg'], $kg['recycled_kg'], $kg['mixed_kg']]);
        } catch (PDOException $e) {
            return match ($e->errorInfo[1] ?? 0) {
                1062 => "No. $id or the name \"$name\" is already a material.",
                1142 => 'Not saved: the database user may not write the materials table (ask IT for INSERT on it).',
                default => 'Not saved.',
            };
        }

        return null;
    }

    /** @return array{0: array<string, array>, 1: list<string>} column => value => label (name lists and enums), and the nullable columns */
    private static function choices(string $key): array
    {
        [, , $schema, $table, $columns] = self::TABLES[$key];
        $choices = [];
        $nullable = [];
        foreach (Database::connection()->query('SHOW COLUMNS FROM ' . self::qualified($schema, $table)) as $c) {
            $col = $c['Field'];
            if (!isset($columns[$col])) {
                continue;
            }
            if ($c['Null'] === 'YES') {
                $nullable[] = $col;
            }
            if (isset($columns[$col][1])) {
                $choices[$col] = self::lookup($columns[$col][1]);
            } elseif (preg_match("/^enum\('(.*)'\)$/", $c['Type'], $m)) {
                $values = explode("','", $m[1]);
                $choices[$col] = array_combine($values, $values);
            }
        }

        return [$choices, $nullable];
    }

    /** id => name, for a column that holds an id or a code. */
    public static function lookup(string $kind): array
    {
        static $cache = [];
        $db = Database::connection();

        return $cache[$kind] ??= match ($kind) {
            'lines'     => $db->query('SELECT id, name FROM production_lines ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR),
            'machines'  => $db->query('SELECT id, code FROM ' . ScanService::machinesTable())->fetchAll(PDO::FETCH_KEY_PAIR),
            'users'     => $db->query('SELECT id, full_name FROM users')->fetchAll(PDO::FETCH_KEY_PAIR),
            'materials' => ScanService::resinLookups()['byId'],
            'yesno'     => [1 => 'Yes', 0 => 'No'],
            'forms'     => ['V' => 'Virgin', 'M' => 'Mixed', 'R' => 'Recycled'],
        };
    }

    private static function config(): array
    {
        return require __DIR__ . '/../Config/database.php';
    }

    private static function qualified(?string $schema, string $table): string
    {
        if ($schema === null) {
            return "`$table`";
        }
        $name = (string) self::config()[$schema];
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new RuntimeException('Invalid schema name.');
        }

        return "`$name`.`$table`";
    }
}
