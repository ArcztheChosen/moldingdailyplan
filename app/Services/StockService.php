<?php

declare(strict_types=1);

/**
 * The material stock of molding_resin (the resin system's own tables, same server), READ ONLY since 2026-12-04: the TC22
 * scanner keeps the stock, and our Scanner (which took a loaded sack OUT as BLEND_OUT) was deleted by the user. This class
 * reads the molding area for the Production stock pages (molding_movements).
 */
final class StockService
{
    /** QR form letter => the masterlist balance column. */
    private const FORMS = ['V' => 'virgin_kg', 'M' => 'mixed_kg', 'R' => 'recycled_kg'];

    /**
     * Production stock (option A3, the user 2026-12-04): the material in the molding area now. molding_movements keeps a running
     * balance_after per resin_id + form (TRANSFER_IN from Logistics, MIX_OUT / MIX_IN, LOAD into a machine), so the newest row of
     * each pair is its kg. Read only. Materials at 0 kg in every form are left out.
     * @return list<array{id:int,name:string,type:string,V:float,R:float,M:float,total:float}> by name
     */
    public static function pools(): array
    {
        $mv = self::table('molding_movements');
        $rows = Database::connection()->query(
            "SELECT v.resin_id, v.form, v.balance_after, r.partcode AS name, r.type FROM $mv v
             JOIN (SELECT MAX(id) AS id FROM $mv GROUP BY resin_id, form) x ON x.id = v.id
             LEFT JOIN " . self::table('masterlist') . ' r ON r.id = v.resin_id'
        )->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $id = (int) $r['resin_id'];
            $out[$id] ??= ['id' => $id, 'name' => (string) ($r['name'] ?? 'Material ' . $id), 'type' => (string) ($r['type'] ?? ''), 'V' => 0.0, 'R' => 0.0, 'M' => 0.0];
            $form = strtoupper((string) $r['form']);
            if (isset(self::FORMS[$form])) {
                $out[$id][$form] += (float) $r['balance_after'];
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
     * @return list<array{at:string,action:string,name:string,form:string,kg:float,sack:?string,machine:?string,by:?string,note:string}>
     */
    public static function movements(array $shift): array
    {
        [$start, $end] = Shift::bounds($shift);
        $stmt = Database::connection()->prepare(
            'SELECT v.resin_id, v.created_at, v.action, v.form, v.kg, v.sack_no, v.machine_code, v.employee_name, v.note, r.partcode AS name
             FROM ' . self::table('molding_movements') . ' v LEFT JOIN ' . self::table('masterlist') . ' r ON r.id = v.resin_id
             WHERE v.created_at >= ? AND v.created_at < ? ORDER BY v.id DESC'
        );
        $stmt->execute([$start, $end]);
        $out = [];
        foreach ($stmt as $r) {
            $out[] = [
                'at' => (string) $r['created_at'], 'action' => (string) $r['action'], 'name' => (string) ($r['name'] ?? 'Material ' . $r['resin_id']),
                'form' => (string) $r['form'], 'kg' => (float) $r['kg'], 'sack' => $r['sack_no'] === null ? null : (string) $r['sack_no'],
                'machine' => $r['machine_code'] === null ? null : (string) $r['machine_code'], 'by' => $r['employee_name'] === null ? null : (string) $r['employee_name'],
                'note' => (string) ($r['note'] ?? ''),
            ];
        }

        return $out;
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
