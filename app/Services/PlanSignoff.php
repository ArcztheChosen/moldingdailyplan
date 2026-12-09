<?php

declare(strict_types=1);

/**
 * Verified by / Received by of a shift's plan, signed on the Sheet preview (option C, the user 2026-11-25; no time shown).
 * No new table (the user, 2026-11-25: "no need ng new database"): each signature is one app_settings row (migration 014),
 * name "signoff 2026-11-25 day verified", value "<user id>|<Y-m-d H:i:s>"; the time is kept only for the check below.
 * The countermeasure: a signature counts only while the plan has not changed after it (plan_line_edits, migration 019,
 * keeps the last add / edit / remove of each line), and Received counts only on a plan that is verified.
 * Who may sign: Verify = every plain admin whose "Admin of" is Planner (Settings -> Users, 2026-12-01; was a
 * "Can verify" switch); never the super admin (the user 2026-12-04: "Admin lang ng Planner ang pwede mag Verify");
 * Receive = every planner and the super admin (the user, 2026-11-26: "mag-re-receive is yung planner").
 * Send for verify (the user, 2026-11-26): the planner asks for the verify with one more row, "... requested" (empty value =
 * cancelled); it counts like a signature, only while the plan has not changed after it. The admins who can verify (then,
 * once verified, those who can receive) see an amber banner on top of every page (option B; waiting()).
 */
final class PlanSignoff
{
    public const KINDS = ['verified', 'received'];

    /** Settings -> General "Sign-off" switch, the super admin's (the user, 2026-11-25). Off: no card, no signing, empty Excel cells. */
    public static function on(): bool
    {
        return AppSettings::on('plan_signoff');
    }

    /**
     * The admins who can verify: every active plain admin whose Admin of is Planner (not the super admin, not sub admins;
     * the user, 2026-11-25: "makikita dapat kung sino pwede"; others hidden since 2026-12-04). Receive is every planner.
     * @return list<array{name:string, verify:bool, receive:bool}>
     */
    public static function admins(): array
    {
        $subs = AppSettings::subAdmins();
        $sides = AppSettings::adminSides();
        $out = [];
        foreach (Database::connection()->query("SELECT id, full_name, employee_id FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY full_name") as $u) {
            if (in_array((int) $u['id'], $subs, true)) {
                continue;
            }
            if (($sides[(int) $u['id']] ?? '') === 'planner') { // only who can verify: Admin of Planner (the user 2026-12-04: the other admins showed as "Not set")
                $out[] = ['name' => (string) $u['full_name'], 'verify' => true, 'receive' => false];
            }
        }

        return $out;
    }

    /**
     * Verify: a plain admin (not a sub admin) whose "Admin of" is Planner (2026-12-01). Receive: any active
     * planner (2026-11-26). The super admin only receives: it never verifies (the user 2026-12-04; it did both since 2026-11-26).
     */
    public static function can(string $kind, int $userId): bool
    {
        $stmt = Database::connection()->prepare('SELECT role, employee_id FROM users WHERE id = ? AND is_active = 1');
        $stmt->execute([$userId]);
        $u = $stmt->fetch();
        if ($u === false) {
            return false;
        }
        if ($u['role'] === 'planner') {
            return $kind === 'received';
        }
        if ($u['role'] !== 'admin') {
            return false;
        }
        if (Auth::isSuperAdminId((string) $u['employee_id'])) {
            return $kind === 'received'; // receives, but never verifies (the user 2026-12-04: "Admin lang ng Planner ang pwede mag Verify"; was both since 2026-11-26)
        }

        // only a plain admin on the Planner side (the user 2026-12-01: "basta admin planner"); sub admins never
        return $kind === 'verified' && !in_array($userId, AppSettings::subAdmins(), true) && (AppSettings::adminSides()[$userId] ?? '') === 'planner';
    }

    /**
     * The sign-off of a shift: per kind the signer's name and whether it still counts, plus the last plan change after
     * the verify (line, machine, action) when the verify no longer counts. ready = app_settings is there.
     * requested = the planner's Send for verify (null when not sent or cancelled).
     * @return array{ready:bool, requested:?array{by:string, valid:bool}, verified:?array{by:string, valid:bool}, received:?array{by:string, valid:bool}, changed:?array{line:string, machine:string, action:string}}
     */
    public static function forShift(array $shift): array
    {
        $out = ['ready' => true, 'requested' => null, 'verified' => null, 'received' => null, 'changed' => null];
        $db = Database::connection();
        try {
            $stmt = $db->prepare("SELECT name, value FROM app_settings WHERE name IN (?, ?, ?) AND value <> ''"); // '' = a cancelled send
            $stmt->execute([self::key($shift, 'verified'), self::key($shift, 'received'), self::key($shift, 'requested')]);
            $rows = $stmt->fetchAll();
        } catch (PDOException) {
            return ['ready' => false] + $out; // app_settings (migration 014) not there
        }
        if ($rows === []) {
            return $out;
        }
        $names = $db->prepare('SELECT full_name FROM users WHERE id = ?');
        $last = self::lastEdit($shift);
        foreach ($rows as $r) {
            // up to two verifiers, "id|time;id|time" (the user, 2026-12-01): the names count while signed after the last plan change
            $all = $ok = [];
            foreach (self::entries((string) $r['value']) as [$userId, $at]) {
                $names->execute([$userId]);
                $all[$userId] = (string) $names->fetchColumn();
                if ($last === null || $at >= $last['at']) {
                    $ok[$userId] = $all[$userId];
                }
            }
            $shown = array_values($ok ?: $all); // signing order: the first signer first
            if (count($shown) === 2 && count($ok) === 2) {
                $shown[0] .= ' (first)'; // two verifiers: who signed first is named (the user, 2026-12-09)
            }
            $out[substr((string) $r['name'], strrpos((string) $r['name'], ' ') + 1)] = ['by' => implode(' / ', $shown), 'valid' => $ok !== [], 'ids' => array_keys($ok), 'at' => (string) (self::entries((string) $r['value'])[count(self::entries((string) $r['value'])) - 1][1] ?? '')];
        }
        if ($out['received'] !== null && !($out['verified']['valid'] ?? false)) {
            $out['received']['valid'] = false; // received on a plan that is not verified (any more) does not count
        }
        if ($out['verified'] !== null && !$out['verified']['valid']) {
            $out['changed'] = ['line' => $last['line'], 'machine' => $last['machine'], 'action' => $last['action']];
        }

        return $out;
    }

    /** Signs the shift's plan as this user. @return string|null error code: denied | not_verified | not_ready */
    public static function sign(string $kind, array $shift, int $userId): ?string
    {
        if (!self::on()) {
            return 'off';
        }
        if (!in_array($kind, self::KINDS, true) || !self::can($kind, $userId)) {
            return 'denied';
        }
        $now = self::forShift($shift);
        if (!$now['ready']) {
            return 'not_ready';
        }
        if ($kind === 'received' && !($now['verified']['valid'] ?? false)) {
            return 'not_verified'; // the plan is verified first, then received
        }
        $at = (string) Database::connection()->query('SELECT NOW()')->fetchColumn(); // the database clock, like plan_line_edits.edited_at
        $value = $userId . '|' . $at;
        if ($kind === 'verified' && ($now['verified']['valid'] ?? false)) {
            // a second verifier joins the first one that still counts; at most two (the user, 2026-12-01: "pwede 2 ang mag verify")
            $other = array_values(array_diff($now['verified']['ids'], [$userId]));
            if (count($other) >= 2) {
                return 'full';
            }
            $old = array_column(self::entries((string) AppSettings::get(self::key($shift, 'verified'))), 1, 0);
            if ($other !== []) {
                $value = $other[0] . '|' . $old[$other[0]] . ';' . $value;
            }
        }
        AppSettings::set(self::key($shift, $kind), $value, $userId);

        return null;
    }

    /**
     * Cancel MY verify (the user, 2026-12-09): only my own signature goes; a second verifier stays. Received on a plan
     * that is no longer verified stops counting by itself (forShift).
     * @return string|null error code: off | denied | not_ready | not_signed
     */
    public static function unsign(array $shift, int $userId): ?string
    {
        if (!self::on()) {
            return 'off';
        }
        if (!self::can('verified', $userId)) {
            return 'denied';
        }
        if (!self::forShift($shift)['ready']) {
            return 'not_ready';
        }
        $key = self::key($shift, 'verified');
        $keep = array_values(array_filter(self::entries((string) AppSettings::get($key)), fn (array $e) => $e[0] !== $userId));
        if (count($keep) === count(self::entries((string) AppSettings::get($key)))) {
            return 'not_signed';
        }
        AppSettings::set($key, implode(';', array_map(fn (array $e) => $e[0] . '|' . $e[1], $keep)), $userId); // '' = nobody (forShift skips it)

        return null;
    }

    /** "id|time;id|time" -> [[id, time], ...] (one entry for every signature before 2026-12-01). @return list<array{0:int,1:string}> */
    private static function entries(string $value): array
    {
        $out = [];
        foreach (array_filter(explode(';', $value)) as $one) {
            [$id, $at] = explode('|', $one, 2) + [1 => ''];
            $out[] = [(int) $id, $at];
        }

        return $out;
    }

    /**
     * Send for verify (true) or Cancel send (false) of the shift's plan, by anyone on the Plan (the user, 2026-11-26).
     * @return string|null error code: off | not_ready | verified (already verified, nothing to ask)
     */
    public static function request(array $shift, int $userId, bool $send): ?string
    {
        if (!self::on()) {
            return 'off';
        }
        $now = self::forShift($shift);
        if (!$now['ready']) {
            return 'not_ready';
        }
        if ($now['verified']['valid'] ?? false) {
            return 'verified';
        }
        $at = (string) Database::connection()->query('SELECT NOW()')->fetchColumn(); // the database clock, like the signatures
        AppSettings::set(self::key($shift, 'requested'), $send ? $userId . '|' . $at : '', $userId);

        return null;
    }

    /**
     * What waits for this admin, for the banner on top of every page (option B, the user 2026-11-26): a plan of the shift
     * running now or the next one that was sent and is not verified (for an admin who can verify), or verified and not
     * received (for one who can receive; the super admin is both). Nothing while Sign-off is off or for anyone else.
     * @return list<array{kind:string, shift:array, by:string}> kind verify | receive; by = who sent / who verified
     */
    public static function waiting(int $userId): array
    {
        if (!self::on()) {
            return [];
        }
        [$verify, $receive] = [self::can('verified', $userId), self::can('received', $userId)];
        if (!$verify && !$receive) {
            return [];
        }
        $out = [];
        foreach ([Shift::current(), Shift::next()] as $shift) {
            $s = self::forShift($shift);
            if ($verify && ($s['requested']['valid'] ?? false) && !($s['verified']['valid'] ?? false)) {
                $out[] = ['kind' => 'verify', 'shift' => $shift, 'by' => $s['requested']['by'], 'at' => $s['requested']['at']];
            } elseif ($receive && ($s['verified']['valid'] ?? false) && !($s['received']['valid'] ?? false)) {
                $out[] = ['kind' => 'receive', 'shift' => $shift, 'by' => $s['verified']['by'], 'at' => $s['verified']['at']];
            }
        }

        return $out;
    }

    /** The Excel's names: only signatures that still count. @return array{verified_by:string, received_by:string} */
    public static function names(array $shift): array
    {
        if (!self::on()) {
            return ['verified_by' => '', 'received_by' => '']; // switched off: signed on paper
        }
        $s = self::forShift($shift);

        return ['verified_by' => ($s['verified']['valid'] ?? false) ? $s['verified']['by'] : '', 'received_by' => ($s['received']['valid'] ?? false) ? $s['received']['by'] : ''];
    }

    /** The app_settings name of one signature or send: "signoff 2026-11-25 day requested" (at most 34 of the 50 characters). */
    private static function key(array $shift, string $kind): string
    {
        return 'signoff ' . $shift['date'] . ' ' . $shift['key'] . ' ' . $kind;
    }

    /** The newest add / edit / remove of a run in the shift (any line). @return array{at:string, line:string, machine:string, action:string}|null */
    private static function lastEdit(array $shift): ?array
    {
        try {
            $stmt = Database::connection()->prepare('SELECT e.edited_at AS at, l.name AS line, e.machine_code AS machine, e.action FROM plan_line_edits e JOIN production_lines l ON l.id = e.line_id WHERE e.plan_date = ? AND e.shift = ? ORDER BY e.edited_at DESC LIMIT 1');
            $stmt->execute([$shift['date'], $shift['key']]);
            $row = $stmt->fetch();
        } catch (PDOException) {
            return null; // migration 019 not run: no change is known
        }

        return $row === false ? null : $row;
    }
}
