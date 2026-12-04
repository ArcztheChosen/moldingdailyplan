<?php

declare(strict_types=1);

/**
 * The material stock of molding_resin (the resin system's own tables, same server). A sack that is Same as plan on the
 * Scanner is loaded into the machine, so it goes OUT of stock as BLEND_OUT (the user, 2026-12-02; the resin system's own
 * TC22 scanner wrote ISSUED). Every balance, Same as plan only, never twice for one sack (the user, 2026-12-02):
 *   stock_transactions  OUT / BLEND_OUT row: resin_id, form, kg, sack_no from the QR (NULL when the sack is not in sacks:
 *                       fk_stock_sack, 2026-12-03); balance_after, machine_id,
 *                       reference = machine code, note "Loaded into machine (scanned machine 1S3B + sack 2600015) [Molding Daily Plan]"
 *   masterlist          virgin_kg / mixed_kg / recycled_kg minus the kg
 *   sacks               remaining_kg minus the kg (only when the sack is registered there)
 *   sack_movements      a BLEND_OUT row (same condition: it needs the sacks row)
 * The scan itself is already saved in scan_logs; a failure here never loses it.
 */
final class StockService
{
    /** QR form letter => the masterlist balance column. */
    private const FORMS = ['V' => 'virgin_kg', 'M' => 'mixed_kg', 'R' => 'recycled_kg'];

    /**
     * Takes one loaded sack out of stock and links the stock row to the scan.
     * @param array{id:int,code:string} $machine
     * @param array{id:int,kg:string,type:string,serial:string} $sack parsed QR (ScanService::parseResinQr)
     * @return array{status:string, kg?:float, balance?:float, before?:float, form?:string, low?:bool} status: issued | already | failed | off;
     *         low = the system had less of that form than the sack (balance below 0): loaded and deducted anyway, with a warning (option A, the user 2026-12-04)
     */
    public static function issue(array $machine, array $sack, int $scanId): array
    {
        if (!AppSettings::on('scanner_on')) {
            return ['status' => 'off']; // Scanner off (2026-12-04): the TC22 scanner keeps the stock, so nothing here (Lab scans too) takes any
        }
        $form = strtoupper(substr($sack['type'], 0, 1));
        $column = self::FORMS[$form] ?? null;
        $kg = round((float) $sack['kg'], 2);
        if ($column === null || $kg <= 0 || strlen($sack['serial']) > 7) { // stock_transactions.sack_no is CHAR(7)
            return ['status' => 'failed'];
        }
        $db = Database::connection();
        $own = !$db->inTransaction(); // a test may hold the transaction and roll it back
        try {
            if ($own) {
                $db->beginTransaction();
            }
            // Already loaded: a load row for this sack (ours = BLEND_OUT WITH a machine_id; the TC22 scanner's = ISSUED) with no
            // RETURNED after it, or a registered sack with nothing left. A blend's own BLEND_OUT has no machine and does not count.
            $stmt = $db->prepare("SELECT MAX(CASE WHEN action = 'ISSUED' OR (action = 'BLEND_OUT' AND machine_id IS NOT NULL) THEN id END) AS issued, MAX(CASE WHEN action = 'RETURNED' THEN id END) AS returned FROM " . self::table('stock_transactions') . ' WHERE sack_no = ?');
            $stmt->execute([$sack['serial']]);
            $last = $stmt->fetch();
            $stmt = $db->prepare('SELECT remaining_kg FROM ' . self::table('sacks') . ' WHERE sack_no = ? FOR UPDATE');
            $stmt->execute([$sack['serial']]);
            $left = $stmt->fetchColumn();
            if (($last['issued'] !== null && (int) $last['returned'] < (int) $last['issued']) || ($left !== false && (float) $left <= 0)) {
                if ($own) {
                    $db->rollBack();
                }

                return ['status' => 'already'];
            }

            $stmt = $db->prepare("SELECT $column FROM " . self::table('masterlist') . ' WHERE id = ? FOR UPDATE'); // $column comes from FORMS, never input
            $stmt->execute([$sack['id']]);
            $balance = $stmt->fetchColumn();
            if ($balance === false) {
                throw new RuntimeException('Material not in the masterlist.');
            }
            $after = round((float) $balance - $kg, 2); // may go below 0 when the stock was not counted in: shown as is, never blocks loading
            $db->prepare("UPDATE " . self::table('masterlist') . " SET $column = ? WHERE id = ?")->execute([$after, $sack['id']]);

            $note = "Loaded into machine (scanned machine {$machine['code']} + sack {$sack['serial']}) [Molding Daily Plan]";
            $db->prepare('INSERT INTO ' . self::table('stock_transactions') . " (resin_id, form, direction, action, kg, balance_after, sack_no, machine_id, reference, note) VALUES (?, ?, 'OUT', 'BLEND_OUT', ?, ?, ?, ?, ?, ?)")
                // sack_no only for a sack registered in sacks: fk_stock_sack refuses any other (the user 2026-12-03);
                // the serial is still in the note, and ScanService::loadedSack (scan_logs) stops a second load of it
                ->execute([$sack['id'], $form, $kg, $after, $left === false ? null : $sack['serial'], $machine['id'], $machine['code'], $note]);
            $txId = (int) $db->lastInsertId();

            if ($left !== false) { // sack_movements needs the sacks row (foreign key)
                $db->prepare('UPDATE ' . self::table('sacks') . ' SET remaining_kg = GREATEST(remaining_kg - ?, 0) WHERE sack_no = ?')->execute([$kg, $sack['serial']]);
                $db->prepare('INSERT INTO ' . self::table('sack_movements') . " (sack_no, movement_type, kg, reference, note) VALUES (?, 'BLEND_OUT', ?, ?, ?)")
                    ->execute([$sack['serial'], $kg, $machine['code'], $note]);
            }
            $db->prepare('UPDATE scan_logs SET stock_tx_id = ? WHERE id = ?')->execute([$txId, $scanId]);
            if ($own) {
                $db->commit();
            }

            return ['status' => 'issued', 'kg' => $kg, 'balance' => $after, 'before' => round((float) $balance, 2), 'form' => $form, 'low' => $after < 0];
        } catch (PDOException | RuntimeException $e) {
            if ($own && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Stock BLEND_OUT failed for scan ' . $scanId . ': ' . $e->getMessage()); // e.g. no INSERT/UPDATE grant on molding_resin

            return ['status' => 'failed'];
        }
    }

    /** A table of the resin database (the schema of ScanService::resinTable). */
    public static function table(string $name): string
    {
        return str_replace('`masterlist`', "`$name`", ScanService::resinTable());
    }
}
