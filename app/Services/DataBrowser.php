<?php

declare(strict_types=1);

/**
 * Settings -> Data (super admin, layout A, the user 2026-12-08): every table the system reads, in one place. Only the
 * columns listed here are ever read, so a login (employee_id) or a password never reaches the page. Only machines are
 * edited here, written straight to the table with no change log (the user 2026-12-08); the rest are view only or edited on their own page.
 */
final class DataBrowser
{
    public const PER_PAGE = 10;
    public const GROUPS = ['edit' => 'Can edit', 'page' => 'Edit on its own page', 'view' => 'View only'];

    // key => [label, group, schema, table, [column => [heading, lookup?]], default sort, direction, pick columns, own page]
    // schema: null = the app's database, else a key of Config/database.php
    private const TABLES = [
        'machines' => ['Machines', 'edit', 'machines_schema', 'machines',
            ['code' => ['Code'], 'line_id' => ['Line', 'lines'], 'sort_order' => ['Order'], 'is_active' => ['Active', 'yesno']], 'line_id', 'asc', ['line_id', 'is_active']],

        'plans' => ['Plan runs', 'page', null, 'plan_items',
            ['plan_date' => ['Date'], 'shift' => ['Shift'], 'machine_code' => ['Machine'], 'part_code' => ['Part Code'], 'mold' => ['Mold'], 'material' => ['Material'], 'target' => ['Target'], 'status' => ['Status']], 'plan_date', 'desc', ['shift', 'status'], 'planner'],
        'parts' => ['Part list', 'page', null, 'planner_masterlist',
            ['part_code' => ['Part Code'], 'mold' => ['Mold'], 'part_name' => ['Part name'], 'material' => ['Material'], 'cavity' => ['Cavity'], 'pw' => ['PW'], 'rw' => ['RW'], 'machines' => ['Machines']], 'part_code', 'asc', [], 'planner/masterlist'],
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
            ['id' => ['No.'], 'partcode' => ['Material'], 'type' => ['Type'], 'virgin_kg' => ['Virgin kg'], 'recycled_kg' => ['Recycled kg'], 'mixed_kg' => ['Mixed kg']], 'partcode', 'asc', ['type']],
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
            'columns' => $columns, 'sort' => $asked, 'dir' => $dir, 'q' => $q, 'filters' => $filters,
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

            $select = array_keys($columns);
            if ($group === 'edit') {
                $select[] = 'id';
            }
            $tie = $key === 'machines' ? ', `sort_order`, `id`' : '';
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

    /**
     * Adds ($id 0) or changes one machine. The code is typed only when adding: movements, box scans and the part list
     * find a machine by its code, so a new code would cut it off from its own history.
     * @return string|null an error for the page, or null when saved
     */
    public static function saveMachine(int $id, array $in): ?string
    {
        $db = Database::connection();
        $table = ScanService::machinesTable();
        $code = trim(is_string($in['code'] ?? null) ? $in['code'] : '');
        $line = (int) ($in['line_id'] ?? 0);
        $order = filter_var($in['sort_order'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 65535]]);
        $active = ($in['is_active'] ?? '') === '1' ? 1 : 0;
        if ($id === 0 && !preg_match('/^[A-Za-z0-9 ._-]{1,30}$/', $code)) {
            return 'Type a machine code (up to 30 letters and numbers).';
        }
        if (!isset(self::lookup('lines')[$line])) {
            return 'Pick a line.';
        }
        if ($order === false) {
            return 'Order is a whole number, 0 or more.';
        }

        try {
            if ($id > 0) {
                $db->prepare("UPDATE $table SET line_id = ?, sort_order = ?, is_active = ? WHERE id = ?")->execute([$line, $order, $active, $id]);
            } else {
                $db->prepare("INSERT INTO $table (line_id, code, sort_order, is_active) VALUES (?, ?, ?, ?)")->execute([$line, $code, $order, $active]);
            }
        } catch (PDOException $e) {
            return match ($e->errorInfo[1] ?? 0) {
                1062 => "$code is already a machine.",
                1142 => 'Not saved: the database user may not write the machines table (ask IT for INSERT and UPDATE on it).',
                default => 'Not saved.',
            };
        }

        return null;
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
