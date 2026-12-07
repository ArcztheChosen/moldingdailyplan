<?php
// Settings: the super admin sees every tab; a sub admin (an admin the super admin chose, 2026-11-19) has no General tab and cannot
// add, change or turn off an admin. $tabs (from the controller) = the tabs this admin may open.
$tabs = array_intersect_key(['general' => 'General', 'users' => 'Users', 'history' => 'Scan history', 'alerts' => 'Alerts', 'machines' => 'Machine log', 'approvals' => 'Approvals', 'test' => 'Lab'], array_flip($tabs));
$roleNames = User::ROLE_NAMES; // 'scanner' only shows on the old scanner account's own row (2026-12-04)
$newRoles = array_intersect_key($roleNames, array_flip(User::NEW_ROLES));
$addRoles = $super ? $newRoles : array_diff_key($newRoles, ['admin' => true]);
// The employee ID is the login (no password), so the list shows only its last 4 characters.
$masked = fn (string $id) => strlen($id) > 4 ? '•••• ' . substr($id, -4) : $id;
?>
<?php // Header option A (the user, 2026-11-23, after a reference picture): title + one line, a small "✓ Saved" instead of the
// green box after a save. Errors keep the alert box. The search was removed (the user, 2026-12-04).
$savedMark = $alertType === 'success';
?>
<div class="settings-head">
  <div>
    <h1 class="page-title">Settings</h1>
    <p class="text-sm text-muted">The switches, users, history and tools of the system.</p>
  </div>
  <div class="settings-head-tools">
<?php if ($savedMark): ?>
    <span class="settings-saved" role="status">✓ <?= e($alertMessage) ?></span>
<?php endif; ?>
  </div>
</div>

<?php // Teams Settings look (option A, the user 2026-12-04): a category list with icons on the left, the tab on the right; a row of chips on a phone
$tabIcons = [
    'general'   => '<path d="M4 6h8M16 6h4M4 12h2M10 12h10M4 18h10M18 18h2"/><circle cx="14" cy="6" r="2"/><circle cx="8" cy="12" r="2"/><circle cx="16" cy="18" r="2"/>',
    'users'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
    'history'   => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
    'alerts'    => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    'machines'  => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
    'approvals' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
    'test'      => '<path d="M9 3h6M10 3v6L5 19a1 1 0 0 0 .9 1.5h12.2A1 1 0 0 0 19 19l-5-10V3"/>',
];
?>
<div class="settings-layout">
<nav class="settings-nav" aria-label="Settings">
<?php foreach ($tabs as $key => $label): ?>
  <a href="<?= e(url('settings?tab=' . $key)) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $tabIcons[$key] ?></svg><?= e($label) ?><?php if ($key === 'approvals' && $pendingCount > 0): ?> <span class="tab-count" aria-label="<?= $pendingCount ?> waiting"><?= $pendingCount ?></span><?php endif; ?></a>
<?php endforeach; ?>
</nav>
<div class="settings-pane">

<?php if (!$savedMark) { require __DIR__ . '/../components/alert.php'; } ?>

<?php if ($tab === 'general'): ?>
<h2 class="settings-title">General</h2>
<p class="text-sm text-muted settings-sub">How the Dashboard and the Machine board work. A change is saved at once.</p>
<?php // option A (the user, 2026-12-04): Teams rows, grouped under a small heading, the name and help on the left and the control on the right ?>
<form class="settings-rows" method="post" action="<?= e(url('settings')) ?>" data-autosubmit>
  <?= csrf_field() ?>
  <p class="set-group">Machine board</p>
  <div class="card set-card"><?php // each group in its own card (the user, 2026-12-04: "Gawin mo tong Card") ?>
  <div class="set-row" id="set_card_view">
    <div class="set-label"><b><label for="board_card_view">Enlarge a card on click</label></b><span>On the Dashboard and the TV board (/board), a click on a machine opens it large, with the machine before and after. Target and Mats show only there.</span></div>
    <div class="set-control"><input class="switch" type="checkbox" role="switch" id="board_card_view" name="board_card_view" value="1"<?= $cardView ? ' checked' : '' ?>></div>
  </div>
  </div>
  <p class="set-group">Alerts</p>
  <div class="card set-card">
  <div class="set-row" id="set_alert_sound"><?php // the /board alert sound (the user, 2026-11-23): a dropdown that saves at once, and Play to hear one first ?>
    <div class="set-label"><b><label for="alert_sound">Alert sound</label></b><span>Played on /board before the voice reads a machine that is different from plan. The TV follows within 15 seconds.</span></div>
    <div class="set-control">
      <span class="sound-pick">
        <select class="input" id="alert_sound" name="alert_sound">
<?php foreach ($alertSounds as $key => $s): ?>
          <option value="<?= e($key) ?>" data-url="<?= e(asset('sounds/' . $s['file'])) ?>"<?= $key === $alertSound ? ' selected' : '' ?>><?= e($s['name']) ?><?= $key === $alertSound ? ' (active)' : '' ?></option>
<?php endforeach; ?>
        </select>
        <button class="btn btn-outline btn-sm" type="button" id="sound_play">Play</button>
      </span>
    </div>
  </div>
  <div class="set-row" id="set_alert_again"><?php // option B (the user, 2026-12-01): a switch + 15 / 30 / 60 min; AppSettings::alertAgain ?>
    <div class="set-label"><b><label for="alert_again">Alert again if not fixed</label></b><span>A closed red alert comes back while the machine is still different from plan (Different from plan and Over Kg only): the /board popup, horn and voice, and the Dashboard and Plan bells. Off: it stays closed until the machine is fixed.</span></div>
    <div class="set-control">
      <span class="seg-pick" role="radiogroup" aria-label="Alert again after">
<?php foreach (AppSettings::ALERT_AGAIN_MINUTES as $min): ?>
        <label><input type="radio" name="alert_again_min" value="<?= $min ?>"<?= $min === $alertAgainMin ? ' checked' : '' ?><?= $alertAgain ? '' : ' disabled' ?>><span><?= $min === 60 ? '1 hour' : $min . ' min' ?></span></label>
<?php endforeach; ?>
      </span>
      <input class="switch" type="checkbox" role="switch" id="alert_again" name="alert_again" value="1"<?= $alertAgain ? ' checked' : '' ?>>
    </div>
  </div>
  </div>
  <p class="set-group">Plan</p>
  <div class="card set-card">
  <div class="set-row" id="set_plan_signoff">
    <div class="set-label"><b><label for="plan_signoff">Plan sign-off</label></b><span>The admins whose Admin of is Planner (Settings → Users) verify the plan on the Sheet preview, a planner receives it, and their names go in the Excel. Off: no Sign-off card, the cells stay empty to sign on paper.</span></div>
    <div class="set-control"><input class="switch" type="checkbox" role="switch" id="plan_signoff" name="plan_signoff" value="1"<?= $planSignoff ? ' checked' : '' ?>></div>
  </div>
  </div>
  <noscript><button class="btn btn-sm" type="submit">Save</button></noscript>
</form>

<?php elseif ($tab === 'approvals'): ?>
<?php // Parts run on a machine they are not registered for (the user's request, 2026-11-19): the Scanner accepts them
      // silently and each machine + part waits here once. Approve = registered for that machine in this system from then on.
      // Chips + search (2026-11-19); a table with checkboxes to decide many at once (option B, the user, 2026-12-01).
$part = fn (array $a) => e($a['part_code']) . ' · ' . ($a['part_name'] !== null ? e($a['part_name']) : '<em class="text-muted">not in the parts list</em>');
$when = fn ($t) => e(date('M j, H:i', strtotime((string) $t)));
$fourM = (require __DIR__ . '/../../app/Config/machine_statuses.php')['four_m']['color']; // every request is a 4M run (the user, 2026-11-19)
$chips = ['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'];
// what each list can change to: Waiting -> both, Approved -> Reject, Rejected -> Approve
$moves = ['pending' => ['approved' => 'Approve', 'rejected' => 'Reject'], 'approved' => ['rejected' => 'Reject'], 'rejected' => ['approved' => 'Approve']][$show];
$btn = fn (string $status) => $status === 'approved' && $show === 'pending' ? 'btn btn-sm' : 'btn btn-sm btn-outline';
?>
<p class="text-sm text-muted">Parts planned or scanned on a machine they are not registered for (production monitoring). Such a run still shows on the Dashboard, but it is left out of the Excel until it is approved. Approve to count the part as registered for that machine in this system only; engineering still has to register it in production monitoring.</p>
<form class="approval-bar" method="get" action="<?= e(url('settings')) ?>">
  <input type="hidden" name="tab" value="approvals">
  <input type="hidden" name="show" value="<?= e($show) ?>">
  <nav class="approval-chips" aria-label="Show">
<?php foreach ($chips as $key => $label): ?>
    <a class="approval-chip" href="<?= e(url('settings?' . http_build_query(['tab' => 'approvals', 'show' => $key] + ($q === '' ? [] : ['q' => $q])))) ?>"<?= $show === $key ? ' aria-current="true"' : '' ?>><?= e($label) ?> <span><?= (int) $counts[$key] ?></span></a>
<?php endforeach; ?>
  </nav>
  <input class="input approval-search" type="search" name="q" value="<?= e($q) ?>" placeholder="Search machine or part" aria-label="Search machine or part">
</form>
<?php if (!$requests): ?>
<p class="text-sm text-muted"><?= $q !== '' ? 'Nothing matches "' . e($q) . '".' : ['pending' => 'Nothing is waiting.', 'approved' => 'Nothing approved yet.', 'rejected' => 'Nothing rejected yet.'][$show] ?></p>
<?php else: ?>
<form class="card approval-table" method="post" action="<?= e(url('settings/approvals/decide')) ?>" id="approval_form">
  <?= csrf_field() ?>
  <input type="hidden" name="show" value="<?= e($show) ?>">
  <table class="history-table">
    <thead><tr>
      <th class="approval-check"><input type="checkbox" id="approval_all" aria-label="Select all"></th>
      <th>Machine</th><th>Part Code · Name</th><th>Requested</th><th>Times</th>
<?php if ($show !== 'pending'): ?><th><?= $show === 'approved' ? 'Approved' : 'Rejected' ?></th><?php endif; ?>
      <th><span class="sr-only">Actions</span></th>
    </tr></thead>
    <tbody>
<?php foreach ($requests as $a): $id = (int) $a['id']; ?>
      <tr>
        <td class="approval-check"><input type="checkbox" name="ids[]" value="<?= $id ?>" aria-label="Select <?= e($a['machine_code'] . ' ' . $a['part_code']) ?>"></td>
        <td data-label="Machine"><span><strong><?= e($a['machine_code']) ?></strong> <span class="status-chip approval-4m" style="background: <?= e($fourM) ?>" title="A part not registered for the machine runs as 4M">4M</span></span></td>
        <td data-label="Part"><?= $part($a) ?></td>
        <td data-label="Requested" class="text-muted"><?= e($a['requested_name']) ?> · <?= $when($a['last_scan_at']) ?></td>
        <td data-label="Times"><?= (int) $a['scans'] ?></td>
<?php if ($show !== 'pending'): ?>        <td data-label="<?= $show === 'approved' ? 'Approved' : 'Rejected' ?>" class="text-muted"><?= e($a['decided_name'] ?? '') ?> · <?= $when($a['decided_at']) ?></td>
<?php endif; ?>
        <td class="approval-actions"><?php foreach ($moves as $status => $label): ?><button class="<?= $btn($status) ?>" type="submit" name="pick" value="<?= $id ?>|<?= $status ?>"><?= $label ?></button><?php endforeach; ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  <div class="approval-bulk">
    <span class="text-sm text-muted" id="approval_count">0 selected</span>
<?php foreach ($moves as $status => $label): ?>
    <button class="<?= $btn($status) ?>" type="submit" name="status" value="<?= $status ?>" data-bulk="<?= $label ?>" disabled><?= $label ?> selected</button>
<?php endforeach; ?>
  </div>
</form>
<script>
  // Select many (option B, 2026-12-01): the bulk buttons say how many and stay off while none is picked
  const boxes = [...document.querySelectorAll('#approval_form [name="ids[]"]')];
  const all = document.querySelector('#approval_all');
  const count = () => {
    const n = boxes.filter((b) => b.checked).length;
    document.querySelector('#approval_count').textContent = n + ' selected';
    all.checked = n === boxes.length; all.indeterminate = n > 0 && n < boxes.length;
    for (const b of document.querySelectorAll('[data-bulk]')) { b.disabled = n === 0; b.textContent = b.dataset.bulk + ' ' + (n || 'selected'); }
  };
  all.addEventListener('change', () => { for (const b of boxes) b.checked = all.checked; count(); });
  for (const b of boxes) b.addEventListener('change', count);
</script>
<?php endif; ?>
<?php if ($masterlistRequests): // Plan -> Masterlist requests (2026-12-04): a planner's new part + mold, or material change; super admin and sub admins decide ?>
<h3 class="set-group">Masterlist requests</h3>
<p class="text-sm text-muted">A planner asked to add a part + mold to the Masterlist, or to change a part's material. Approve adds the row (and links its material in molding_resin.part_resins when the part has none, so it is on the Plan) or writes the new material for every mold of the part. Until then nothing changes.</p>
<form class="card approval-table" method="post" action="<?= e(url('settings/approvals/masterlist')) ?>">
  <?= csrf_field() ?>
  <table class="history-table">
    <thead><tr><th>Request</th><th>Part Code · Name</th><th>Details</th><th>Requested</th><th>Decided</th><th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
<?php foreach ($masterlistRequests as $c): $waits = $c['status'] === 'pending'; $add = $c['kind'] === 'add'; $d = $add ? (array) json_decode((string) $c['data'], true) : []; ?>
      <tr>
        <td data-label="Request"><span class="status-chip<?= $add ? ' is-new' : '' ?>"><?= $add ? 'New part' : 'Material' ?></span></td>
        <td data-label="Part"><?= e($c['part_code']) ?><?= $add ? ' #' . (int) $c['mold'] . ($c['extra'] !== '' ? ' ' . e($c['extra']) : '') : '' ?><?= $c['part_name'] ? ' · ' . e($c['part_name']) : '' ?></td>
        <td data-label="Details"><?php if ($add): ?><?= e((string) ($d['material'] ?? '—')) ?><span class="text-muted"> · Cav. <?= e((string) (($d['cavity'] ?? '') ?: '—')) ?> · PW <?= e((string) (($d['pw'] ?? '') ?: '—')) ?> · RW <?= e((string) (($d['rw'] ?? '') ?: '—')) ?> · Machines <?= e((string) (($d['machines'] ?? '') ?: 'none')) ?></span><?php else: ?><?= e(MasterlistRequests::name((int) $c['old_resin_id'])) ?> → <strong><?= e(MasterlistRequests::name((int) $c['new_resin_id'])) ?></strong><?php endif; ?></td>
        <td data-label="Requested" class="text-muted"><?= e((string) $c['requested_name']) ?> · <?= $when($c['requested_at']) ?></td>
        <td data-label="Decided" class="text-muted"><?= $waits ? 'Waiting' : e(($c['status'] === 'approved' ? 'Approved' : 'Rejected') . ' · ' . $c['decided_name']) . ' · ' . $when($c['decided_at']) ?></td>
        <td class="approval-actions"><?php if ($waits): ?><button class="btn btn-sm" type="submit" name="pick" value="<?= (int) $c['id'] ?>|approved">Approve</button><button class="btn btn-sm btn-outline" type="submit" name="pick" value="<?= (int) $c['id'] ?>|rejected">Reject</button><?php endif; ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</form>
<?php endif; ?>

<?php elseif ($tab === 'users'): ?>
<form class="card user-add" method="post" action="<?= e(url('settings/users/add')) ?>">
  <?= csrf_field() ?>
  <div>
    <label class="text-xs text-muted" for="employee_id">Employee ID</label>
    <input class="input" id="employee_id" name="employee_id" maxlength="30" required autocomplete="off">
  </div>
  <div>
    <label class="text-xs text-muted" for="full_name">Full name</label>
    <input class="input" id="full_name" name="full_name" maxlength="150" required autocomplete="off">
  </div>
  <div>
    <label class="text-xs text-muted" for="role">Role</label>
    <select class="input" id="role" name="role">
<?php foreach ($addRoles as $value => $name): ?>
      <option value="<?= e($value) ?>"<?= $value === 'mh' ? ' selected' : '' ?>><?= e($name) ?></option>
<?php endforeach; ?>
    </select>
  </div>
  <button class="btn btn-sm" type="submit">Add user</button>
</form>

<?php // Show one role only (the user, 2026-12-04: "makikita mo lang kung sino yung planner"): filters the rows in the page, no reload ?>
<?php $roleCounts = array_count_values(array_column($users, 'role')); ?>
<div class="user-filter">
  <label class="text-xs text-muted" for="user_role_filter">Show</label>
  <select class="input" id="user_role_filter">
    <option value="">All roles (<?= count($users) ?>)</option>
<?php foreach ($roleNames as $value => $name): if (empty($roleCounts[$value])) continue; ?>
    <option value="<?= e($value) ?>"><?= e($name) ?> (<?= $roleCounts[$value] ?>)</option>
<?php endforeach; ?>
  </select>
</div>
<div class="card user-list<?= $super ? ' with-sub' : '' ?>">
  <div class="user-row user-head text-xs text-muted" aria-hidden="true"><span>Name</span><span>Employee ID</span><span>Role</span><span>Active</span><?= $super ? '<span>Sub admin</span><span>Admin of</span>' : '' ?></div>
<?php foreach ($users as $u): $self = (int) $u['id'] === $me; $locked = $self || (!$super && $u['role'] === 'admin'); // a sub admin cannot change an admin ?>
  <form class="user-row<?= $u['is_active'] ? '' : ' is-off' ?>" data-role="<?= e($u['role']) ?>" method="post" action="<?= e(url('settings/users/update')) ?>"<?= $locked ? '' : ' data-autosubmit' ?>>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
    <span class="text-sm"><?= e($u['full_name']) ?><?= $self ? ' <span class="badge">You</span>' : '' ?></span>
    <span class="text-sm text-muted"><?= e($masked((string) $u['employee_id'])) ?></span>
    <select class="input" name="role" aria-label="Role of <?= e($u['full_name']) ?>"<?= $locked ? ' disabled' : '' ?>>
<?php foreach (($locked ? $roleNames : $addRoles + ($u['role'] === 'scanner' ? ['scanner' => 'Scanner'] : [])) as $value => $name): ?>
      <option value="<?= e($value) ?>"<?= $u['role'] === $value ? ' selected' : '' ?>><?= e($name) ?></option>
<?php endforeach; ?>
    </select>
    <input class="switch" type="checkbox" role="switch" name="active" value="1" aria-label="<?= e($u['full_name']) ?> can log in"<?= $u['is_active'] ? ' checked' : '' ?><?= $locked ? ' disabled' : '' ?>>
<?php if ($super): // the super admin chooses which admins are sub admins (a limited Settings); only on an admin row ?>
<?php if ($u['role'] === 'admin' && !$self): ?>
    <input class="switch" type="checkbox" role="switch" name="sub" value="1" aria-label="<?= e($u['full_name']) ?> is a sub admin"<?= in_array((int) $u['id'], $subAdmins, true) ? ' checked' : '' ?>>
<?php else: ?>
    <span></span>
<?php endif; ?>
<?php // "Admin of" (option B, the user 2026-12-01): a plain admin's side, All / Planner / MH / Viewer (MH 2026-12-08 and Viewer, which replaced Scanner 2026-12-04: Dashboard + Production stock only); only Planner verifies the plan (replaced "Can verify"; "basta admin planner"). Never on the super admin or a sub admin. ?>
<?php if ($u['role'] === 'admin' && !$self && !in_array((int) $u['id'], $subAdmins, true)): $side = $adminSides[(int) $u['id']] ?? ''; ?>
    <select class="input" name="side" aria-label="<?= e($u['full_name']) ?> is admin of"><?php // a dropdown like Role (the user, 2026-12-04; was a segmented pick) ?>
<?php foreach (['' => 'All', 'planner' => 'Planner', 'mh' => 'MH', 'viewer' => 'Viewer'] as $value => $name): ?>
      <option value="<?= $value ?>"<?= $side === $value ? ' selected' : '' ?>><?= $name ?></option>
<?php endforeach; ?>
    </select>
<?php else: ?>
    <span></span>
<?php endif; ?>
<?php endif; ?>
  </form>
<?php endforeach; ?>
</div>
<p class="text-xs text-muted">No delete: a user who left is turned off, so old scans and notes keep the name. A change applies at once.</p>

<?php elseif ($tab === 'machines'): ?>
<?php // Machine log (option A, the user's choice, 2026-11-20): one machine, date and shift; every sack scanned on it, grouped by run.
$all = array_merge(...array_column($logRuns, 'rows'));
$sacks = array_filter($all, fn (array $r) => $r['sack'] !== null);
$notSame = array_filter($all, fn (array $r) => in_array(ScanService::historyResult($r)[1], ['part', 'material'], true));
$code = array_column($machines, 'code', 'id')[$log['machine']] ?? '';
?>
<form class="history-filters" method="get" action="<?= e(url('settings')) ?>" data-autosubmit>
  <input type="hidden" name="tab" value="machines">
  <select class="input" name="shift" aria-label="Shift"><?php // the shift first (the user, 2026-11-20) ?>
    <option value="">Both shifts</option>
    <option value="day"<?= $log['shift'] === 'day' ? ' selected' : '' ?>>Day shift</option>
    <option value="night"<?= $log['shift'] === 'night' ? ' selected' : '' ?>>Night shift</option>
  </select>
  <select class="input" name="line" aria-label="Line">
<?php foreach ($log['lines'] as $line): ?>
    <option<?= $line === $log['line'] ? ' selected' : '' ?>><?= e($line) ?></option>
<?php endforeach; ?>
  </select>
  <select class="input" name="machine" aria-label="Machine">
<?php foreach (array_filter($machines, fn (array $m) => $m['line'] === $log['line']) as $m): ?>
    <option value="<?= (int) $m['id'] ?>"<?= (int) $m['id'] === $log['machine'] ? ' selected' : '' ?>><?= e($m['code']) ?></option>
<?php endforeach; ?>
  </select>
  <input class="input" type="date" name="date" value="<?= e($log['date']) ?>" aria-label="Date" required>
  <noscript><button class="btn btn-sm" type="submit">Show</button></noscript>
</form>

<?php if (!$all): ?>
<p class="text-sm text-muted">No scans on <?= e($code) ?> for this date and shift.</p>
<?php else: ?>
<p class="log-sum">
  <strong><?= e($code) ?></strong>
  <span><?= count($sacks) ?> <?= count($sacks) === 1 ? 'sack' : 'sacks' ?></span>
  <span><?= e(rtrim(rtrim(number_format(array_sum(array_column($sacks, 'kg')), 2, '.', ''), '0'), '.')) ?> kg</span>
  <span>First <?= e(date('H:i', strtotime((string) $all[0]['scanned_at']))) ?> · Last <?= e(date('H:i', strtotime((string) end($all)['scanned_at']))) ?></span>
<?php if ($notSame): ?>
  <span class="history-result" data-tone="part"><?= count($notSame) ?> different from plan</span>
<?php endif; ?>
</p>
<?php foreach ($logRuns as $run): ?>
<h2 class="log-run"><?= e($run['run'] ?? 'No run') ?><?php if ($run['material'] !== null): ?> <span class="text-muted">· Plan <?= e($run['material']) ?></span><?php endif; ?></h2>
<div class="card history">
  <table class="history-table">
    <thead><tr><th>Time</th><th>Sack no.</th><th>Mold</th><th>Material</th><th>Type</th><th>kg</th><th>Result</th><th>By</th></tr></thead>
    <tbody>
<?php foreach ($run['rows'] as $i => $r): [$label, $tone] = ScanService::historyResult($r); ?>
      <tr data-page="<?= intdiv($i, 10) + 1 ?>"<?= $i >= 10 ? ' hidden' : '' ?>><?php // 10 rows a page, page numbers under the table (the user, 2026-11-25) ?>
        <td data-label="Time"><span><?= e(date('H:i', strtotime((string) $r['scanned_at']))) ?><?php if ($log['shift'] === ''): ?> <span class="text-muted"><?= $r['shift'] === 'night' ? 'Night' : 'Day' ?></span><?php endif; ?></span></td>
        <td data-label="Sack no."><?= e($r['sack'] ?? '—') ?></td>
        <td data-label="Mold"><?= e(ScanService::moldLabel($r['mold'] ?? null) ?? '—') ?></td><?php // the scanned mold (2026-11-24) ?>
        <td data-label="Material"><?= e($r['resin'] ?? 'Unknown') ?></td>
<?php [$typeName, $typeTone] = ['V' => ['Virgin', 'info'], 'M' => ['Mixed', 'warning'], 'R' => ['Recycled', 'success']][$r['sack_type'] ?? ''] ?? [$r['sack_type'] ?? '—', '']; // option B, colored text only (the user, 2026-11-25) ?>
        <td data-label="Type"><span class="sack-text"<?= $typeTone ? ' data-tone="' . $typeTone . '"' : '' ?>><?= e($typeName) ?></span></td>
        <td data-label="kg"><?= $r['kg'] === null ? '—' : e(rtrim(rtrim(number_format($r['kg'], 2, '.', ''), '0'), '.')) ?></td>
        <td data-label="Result"><span class="history-result" data-tone="<?= e($tone) ?>"><?= e($label) ?></span></td>
        <td data-label="By"><?= e($r['user']) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
<?php if (($pages = (int) ceil(count($run['rows']) / 10)) > 1): ?>
  <nav class="log-pages" aria-label="Pages of <?= e($run['run'] ?? 'No run') ?>">
    <button class="btn btn-sm btn-outline" type="button" data-step="-1" aria-label="Previous page" disabled>‹</button>
<?php for ($p = 1; $p <= $pages; $p++): ?>
    <button class="btn btn-sm btn-outline" type="button" data-go="<?= $p ?>"<?= $p === 1 ? ' aria-current="page"' : '' ?>><?= $p ?></button>
<?php endfor; ?>
    <button class="btn btn-sm btn-outline" type="button" data-step="1" aria-label="Next page">›</button>
    <span class="text-xs text-muted"><?= count($run['rows']) ?> sacks</span>
  </nav>
<?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php elseif ($tab === 'test'): ?>
<?php // Lab (super admin; option A "console", the user 2026-11-24): test tiles, the Plan + scans form behind tile 01, and a console of what every test made. Rows go in the normal tables; Clear deletes only the ids in storage/test-data.json. ?>
<section class="card lab" aria-labelledby="lab_title">
  <header class="lab-head">
    <div class="lab-name">
      <svg class="lab-icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6M10 3v6L5.2 19.6A1 1 0 0 0 6.1 21h11.8a1 1 0 0 0 .9-1.4L14 9V3M7.5 15h9"/></svg>
      <h2 class="lab-title" id="lab_title">Lab</h2>
      <form method="get" action="<?= e(url('settings')) ?>"><?php // the shift every test runs on: now or the next shift (the user, 2026-11-26) ?>
        <input type="hidden" name="tab" value="test">
        <select class="lab-chip lab-shift mono" name="pick" id="lab_shift" aria-label="Shift the tests run on">
<?php foreach ($testShifts as $i => $s): ?>
          <option value="<?= e($s['date'] . ' ' . $s['key']) ?>"<?= $s === $testShift ? ' selected' : '' ?>><?= e(date('D M j', strtotime($s['date']))) ?> · <?= $s['key'] === 'night' ? 'Night' : 'Day' ?> · <?= $i === 0 ? 'now' : 'next' ?></option>
<?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-sm" type="submit">Go</button></noscript>
      </form>
    </div>
    <div class="lab-tools">
<?php [$liveRuns, $liveScans] = $testRows; ?>
      <span class="lab-chip"><span class="lab-dot"<?= $liveRuns + $liveScans > 0 ? ' data-on' : '' ?>></span><?= $liveRuns + $liveScans > 0 ? e("$liveRuns test runs · $liveScans scans live") : 'No test data · all real' ?></span>
<?php if ($testSummary): ?>
      <form method="post" action="<?= e(url('settings/test/remove')) ?>" class="test-clear"><?php // a confirm on the page, not window.confirm (blocked in some browsers; 2026-11-23) ?>
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-outline" type="button" id="test_clear_ask">Clear all</button>
        <span class="test-clear-confirm" id="test_clear_confirm" hidden>
          <span class="text-sm">Clear ALL test data? Real plans and scans stay.</span>
          <button class="btn btn-sm btn-destructive" type="submit">Yes, clear all</button>
          <button class="btn btn-sm btn-outline" type="button" id="test_clear_cancel">Cancel</button>
        </span>
      </form>
<?php endif; ?>
    </div>
  </header>

  <div class="lab-body"><?php // tests on the left, the console on the right (the user, 2026-11-25); stacked on a phone ?>
  <div class="lab-left">
  <form class="lab-tests" method="post" action="<?= e(url('settings/test/extra')) ?>"><?php // one test per tile; each extra test takes one machine with no real plan in the shift running now ?>
    <?= csrf_field() ?><input type="hidden" name="date" value="<?= e($testShift['date']) ?>"><input type="hidden" name="shift" value="<?= e($testShift['key']) ?>">
    <button class="lab-test" type="button" aria-expanded="false" aria-controls="lab_plan"><span class="lab-no">01</span><span class="lab-test-name">Plan + scans</span><span class="lab-test-what">Lines and a mix of results</span></button>
<?php $no = 2; foreach (TestData::EXTRA as $kind => [$name, $what, $short]): ?>
    <button class="lab-test"<?= $kind === 'sack_types' ? ' type="button" aria-expanded="false" aria-controls="lab_sacks"' : ' type="submit" name="kind" value="' . e($kind) . '"' ?> title="<?= e($what) ?>"><span class="lab-no"><?= sprintf('%02d', $no++) ?></span><span class="lab-test-name"><?= e($name) ?></span><span class="lab-test-what"><?= e($short) ?></span></button>
<?php endforeach; ?>
<?php $sound = AppSettings::alertSound(); // plays the alert sound picked in General, nothing is saved (2026-12-01) ?>
    <button class="lab-test" type="button" id="lab_sound" data-src="<?= e($sound['url']) ?>" title="Plays the alert sound of Settings → General on this PC. Nothing is saved."><span class="lab-no"><?= sprintf('%02d', $no) ?></span><span class="lab-test-name">Sound check</span><span class="lab-test-what"><?= e($sound['name']) ?> · no data</span></button>
  </form>

  <form class="lab-plan" id="lab_sacks" method="post" action="<?= e(url('settings/test/extra')) ?>" hidden><?php // Sack types: how many of each (option B, the user 2026-11-25) ?>
    <?= csrf_field() ?><input type="hidden" name="kind" value="sack_types"><input type="hidden" name="date" value="<?= e($testShift['date']) ?>"><input type="hidden" name="shift" value="<?= e($testShift['key']) ?>">
    <p class="text-xs text-muted">Good sacks of the run's own material, in this order: Virgin, then Mixed, then Recycled. 0 = none, up to 5 each.</p>
    <div class="test-row">
<?php foreach (['virgin' => ['Virgin', 'badge-info'], 'mixed' => ['Mixed', 'badge-warning'], 'recycled' => ['Recycled', 'badge-success']] as $field => [$label, $color]): // the board's badge colors ?>
      <label class="test-num"><span class="badge sack-type <?= $color ?>"><?= $label ?></span><input class="input" type="number" name="<?= $field ?>" min="0" max="5" value="1" aria-label="<?= $label ?> sacks"></label>
<?php endforeach; ?>
      <span class="text-sm text-muted" id="lab_sacks_total"></span>
    </div>
    <div class="test-row"><button class="btn btn-sm" type="submit">Run Sack types</button></div>
  </form>

  <form class="lab-plan" id="lab_plan" method="post" action="<?= e(url('settings/test/create')) ?>" hidden>
    <?= csrf_field() ?>
    <?php // option A (the user, 2026-11-26): labels on the left, Lines as pills, the shift of the Lab chip, Run at the bottom ?>
    <p class="text-xs text-muted">One test run on every machine of the picked lines, and the scans you ask for (the rest not scanned). Machines with a real run in that shift are left alone.</p>
    <input type="hidden" name="date" value="<?= e($testShift['date']) ?>"><input type="hidden" name="shift" value="<?= e($testShift['key']) ?>">
    <div class="lab-grid">
      <span class="lab-grid-label">Shift</span>
      <span class="lab-grid-value"><span class="lab-chip mono"><?= e(date('D M j', strtotime($testShift['date']))) ?> · <?= $testShift['key'] === 'night' ? 'Night' : 'Day' ?> · <?= $testShift === Shift::current() ? 'now' : 'next' ?></span><span class="text-xs text-muted">from the Lab chip</span></span>
      <span class="lab-grid-label" id="lab_lines_label">Lines</span>
      <div class="lab-pills" role="group" aria-labelledby="lab_lines_label">
<?php $i = 0; foreach ($testLines as $line => $count): ?>
        <label class="lab-pill"><input class="sr-only" type="checkbox" name="lines[]" value="<?= e($line) ?>" data-machines="<?= (int) $count ?>"<?= $i++ < 3 ? ' checked' : '' ?>><?= e($line) ?> <span class="lab-pill-count"><?= (int) $count ?></span></label>
<?php endforeach; ?>
      </div>
      <span class="lab-grid-label">Scans</span>
      <span class="lab-grid-value">
        <label class="test-num"><input class="input" type="number" name="mismatch" id="test_mismatch" min="0" value="12"> Different</label>
        <label class="test-num"><input class="input" type="number" name="same" id="test_same" min="0" value="12"> Same</label>
      </span>
    </div>
    <div class="lab-plan-foot">
      <span class="text-xs text-muted" id="test_rest"></span>
      <button class="btn btn-sm" type="submit">Run Plan + scans</button>
    </div>
  </form>

  </div>

  <div class="lab-term"><?php // a bash window: three dots + title bar on top (option A, the user 2026-11-25); the bar is only a look, nothing to click ?>
    <?php $who = strtolower(implode('', array_map(fn (string $w) => $w[0], preg_split('/\s+/', trim(Auth::user()['full_name'] ?? 'lab'), -1, PREG_SPLIT_NO_EMPTY)))); ?>
    <div class="lab-term-bar mono" aria-hidden="true"><span class="lab-term-dot"></span><span class="lab-term-dot"></span><span class="lab-term-dot"></span><span class="lab-term-title"><?= e($who) ?>@trc: ~/lab — bash</span></div>
  <div class="lab-console mono" id="lab_console" role="log" aria-label="Lab console" tabindex="0">
<?php if (!$testLog): ?>
    <p><span class="lab-at">--:--:--</span> <span class="lab-cmd">$ lab ready</span></p>
    <p><span class="lab-at">--:--:--</span> pick a test; what it makes shows here</p>
<?php endif; ?>
<?php $today = date('Y-m-d'); foreach ($testLog as $entry): $at = strtotime($entry['at']); $time = (date('Y-m-d', $at) === $today ? '' : date('M j ', $at)) . date('H:i:s', $at); ?>
    <p><span class="lab-at"><?= e($time) ?></span> <span class="lab-cmd">$ <?= e($entry['cmd']) ?></span></p>
<?php foreach ($entry['lines'] as [$text, $tone]): ?>
    <p><span class="lab-at"><?= e($time) ?></span> <span<?= $tone !== '' ? ' data-tone="' . e($tone) . '"' : '' ?>><?= e($text) ?></span></p>
<?php endforeach; ?>
<?php endforeach; ?>
    <p><span class="lab-cursor" aria-hidden="true"></span></p>
  </div>
  </div>
  </div>

  <p class="lab-now text-xs text-muted"><?php if (!$testSummary): ?>Test data now: none. Every plan and scan in the system is real.<?php else: ?>Test data now: <?= e(implode(' · ', array_map(fn (array $s) => date('M j', strtotime($s['date'])) . ' ' . ($s['shift'] === 'night' ? 'Night' : 'Day') . ' — ' . implode(', ', $s['lines']) . ' (' . (int) $s['runs'] . ' runs)', $testSummary))) ?><?php endif; ?></p>
</section>

<?php elseif ($tab === 'alerts'): ?>
<?php // Alerts (option B, cards like the /board popup, the user 2026-11-23): every "not same" scan, Plan next to Scanned. ?>
<form class="history-filters" method="get" action="<?= e(url('settings')) ?>" data-autosubmit>
  <input type="hidden" name="tab" value="alerts">
  <input class="input" type="date" name="date" value="<?= e($filters['date']) ?>" aria-label="Date">
  <select class="input" name="shift" aria-label="Shift">
    <option value="">All shifts</option>
    <option value="day"<?= $filters['shift'] === 'day' ? ' selected' : '' ?>>Day shift</option>
    <option value="night"<?= $filters['shift'] === 'night' ? ' selected' : '' ?>>Night shift</option>
  </select>
  <select class="input" name="line" aria-label="Line">
    <option value="">All lines</option>
<?php foreach ($lines as $line): ?>
    <option<?= $line === $filters['line'] ? ' selected' : '' ?>><?= e($line) ?></option>
<?php endforeach; ?>
  </select>
  <span class="text-sm text-muted"><?= (int) $total ?> <?= $total === 1 ? 'alert' : 'alerts' ?></span>
  <noscript><button class="btn btn-sm" type="submit">Show</button></noscript>
</form>

<?php if (!$rows): ?>
<p class="text-sm text-muted">No alerts for these filters: every scan was the same as the plan.</p>
<?php else: ?>
<div class="alert-history">
<?php foreach ($rows as $r): // rows from ScanService::alertRow, or ScanService::overMax (kind 'over') / noScan (kind 'noscan') / overKg (kind 'kg') / noStock (kind 'stock') ?>
  <article class="alert-card<?= in_array($r['kind'] ?? '', ['over', 'noscan', 'stock'], true) ? ' is-over' : '' ?>">
    <div class="alert-card-head"><span><?= e($r['line']) ?><?= ['over' => ' · Over produced', 'noscan' => ' · No material scanned', 'kg' => ' · Over Kg', 'stock' => ' · Not enough stock'][$r['kind'] ?? ''] ?? '' ?></span><span><?= e(date('M j, H:i', strtotime((string) $r['scanned_at']))) ?> · <?= $r['shift'] === 'night' ? 'Night' : 'Day' ?></span></div>
    <div class="alert-card-body">
      <p class="alert-card-code"><?= e($r['machine']) ?></p>
      <?php if (($r['kind'] ?? '') === 'noscan'): // boxes packed, no scan of the run in that shift or the one before ?>
      <dl class="alert-card-rows">
        <dt></dt><dd class="alert-card-col">Produced</dd><dd class="alert-card-col">Scan</dd>
        <dt><?= e($r['plan_code']) ?></dt><dd><?= number_format($r['produced']) ?> pcs</dd><dd class="is-over">No scan</dd>
      </dl>
      <p class="alert-card-by">First box at <?= e($r['time']) ?></p>
    </div>
  </article>
      <?php continue; endif; ?>
      <?php if (($r['kind'] ?? '') === 'stock'): // a loaded sack the system had too little of (ScanService::noStock, 2026-12-04) ?>
      <dl class="alert-card-rows">
        <dt></dt><dd class="alert-card-col">In system</dd><dd class="alert-card-col">Taken</dd>
        <dt><?= e($r['material'] . ' · ' . $r['form']) ?></dt><dd><?= e((string) $r['before']) ?> kg</dd><dd class="is-over"><?= e((string) $r['kg']) ?> kg · left <?= e((string) $r['after']) ?> kg</dd>
      </dl>
      <p class="alert-card-by">Loaded anyway · count the stock in · By <?= e($r['by']) ?></p>
    </div>
  </article>
      <?php continue; endif; ?>
      <?php if (($r['kind'] ?? '') === 'over'): // the box that passed the max of the run's range Target ?>
      <dl class="alert-card-rows">
        <dt></dt><dd class="alert-card-col">Max</dd><dd class="alert-card-col">Produced</dd>
        <dt><?= e($r['plan_code']) ?></dt><dd><?= number_format($r['max']) ?> pcs</dd><dd class="is-over"><?= number_format($r['produced']) ?> pcs</dd>
      </dl>
      <p class="alert-card-by">Passed the max at <?= e($r['time']) ?></p>
    </div>
  </article>
      <?php continue; endif; ?>
      <?php if (($r['kind'] ?? '') === 'kg'): // the sack that passed the max of the run's Mats (ScanService::overKg) ?>
      <dl class="alert-card-rows">
        <dt></dt><dd class="alert-card-col">Max</dd><dd class="alert-card-col">Loaded</dd>
        <dt><?= e($r['plan_code']) ?></dt><dd><?= e((string) $r['max']) ?> kg</dd><dd class="is-bad"><?= e((string) $r['kg']) ?> kg</dd>
      </dl>
      <p class="alert-card-by">Passed the max at <?= e($r['time']) ?> · By <?= e($r['by']) ?></p>
    </div>
  </article>
      <?php continue; endif; ?>
      <dl class="alert-card-rows">
        <dt></dt><dd class="alert-card-col">Plan</dd><dd class="alert-card-col">Scanned</dd>
        <dt><?= e($r['part_label'] ?? 'Part Code') ?></dt><dd><?= e($r['plan_code'] ?? '—') ?></dd><dd<?= $r['part_bad'] ? ' class="is-bad"' : '' ?>><?= e($r['part_code'] ?? '—') ?></dd>
        <dt>Material</dt><dd><?= e($r['plan_material'] ?? '—') ?></dd><dd<?= $r['material_bad'] ? ' class="is-bad"' : '' ?>><?= e($r['material']) ?></dd>
      </dl>
      <p class="alert-card-by">By <?= e($r['by']) ?></p>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php
  $pages = (int) ceil($total / ScanService::HISTORY_PAGE);
  $link = fn (int $p) => url('settings?' . http_build_query(['tab' => 'alerts'] + $filters + ['page' => $p]));
?>
<p class="history-pages text-xs text-muted">
  <?= count($rows) ?> of <?= $total ?> alerts
<?php if ($pages > 1): ?>
  · <?php if ($page > 1): ?><a href="<?= e($link($page - 1)) ?>">‹ Newer</a><?php endif; ?>
  Page <?= $page ?> of <?= $pages ?>
  <?php if ($page < $pages): ?><a href="<?= e($link($page + 1)) ?>">Older ›</a><?php endif; ?>
<?php endif; ?>
</p>
<?php endif; ?>

<?php else: ?>
<?php // Layout A (the user's choice, 2026-11-19): result chips with counts, the date and shift, a search; the table below.
$chipLink = fn (string $group) => url('settings?' . http_build_query(['tab' => 'history'] + array_filter(['group' => $group] + $filters, fn ($v) => $v !== '') + ['date' => $filters['date']]));
$groups = ['' => ['All', $counts['everything'] ?? 0], 'same' => ['Same as plan', $counts['same'] ?? 0], 'notsame' => ['Different from plan', $counts['notsame'] ?? 0], 'unchecked' => ['Not checked', $counts['unchecked'] ?? 0]];
?>
<form class="history-filters" method="get" action="<?= e(url('settings')) ?>" data-autosubmit>
  <input type="hidden" name="tab" value="history">
  <input type="hidden" name="group" value="<?= e($filters['group']) ?>">
  <nav class="approval-chips" aria-label="Result">
<?php foreach ($groups as $key => [$label, $n]): ?>
    <a class="approval-chip" href="<?= e($chipLink($key)) ?>"<?= $filters['group'] === $key ? ' aria-current="true"' : '' ?>><?= e($label) ?> <span><?= (int) $n ?></span></a>
<?php endforeach; ?>
  </nav>
  <input class="input" type="date" name="date" value="<?= e($filters['date']) ?>" aria-label="Date">
  <select class="input" name="shift" aria-label="Shift">
    <option value="">All shifts</option>
    <option value="day"<?= $filters['shift'] === 'day' ? ' selected' : '' ?>>Day shift</option>
    <option value="night"<?= $filters['shift'] === 'night' ? ' selected' : '' ?>>Night shift</option>
  </select>
  <input class="input approval-search" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Machine, part or user" aria-label="Search machine, part code or user">
  <noscript><button class="btn btn-sm" type="submit">Show</button></noscript>
</form>

<?php if (!$rows): ?>
<p class="text-sm text-muted"><?= $filters['q'] !== '' ? 'Nothing matches "' . e($filters['q']) . '".' : 'No scans for these filters.' ?></p>
<?php else: ?>
<div class="card history">
  <table class="history-table">
    <thead><tr><th>Time</th><th>M/C</th><th>Part Code</th><th>Material</th><th>Result</th><th>By</th></tr></thead>
    <tbody>
<?php foreach ($rows as $r): [$label, $tone] = ScanService::historyResult($r); ?>
      <tr>
        <td data-label="Time"><span><?= e(date('M j, H:i', strtotime((string) $r['scanned_at']))) ?> <span class="text-muted"><?= $r['shift'] === 'night' ? 'Night' : 'Day' ?></span></span></td>
        <td data-label="M/C"><strong><?= e($r['machine']) ?></strong></td>
        <td data-label="Part Code"><?= e($r['part_code'] ?? '—') ?><?php if (($m = ScanService::moldLabel($r['mold'] ?? null)) !== null): // the scanned mold (2026-11-24) ?> <span class="text-muted"><?= e($m) ?></span><?php endif; ?><?php if (($r['part_registered'] ?? null) !== null && (int) $r['part_registered'] === 0): // scan_logs.part_registered = 0 (migration 016): the board's warning icon ?> <span class="history-unreg" title="Item not registered" aria-label="Item not registered">⚠</span><?php endif; ?></td>
        <td data-label="Material"><?= e($r['resin'] ?? 'Unknown') ?></td>
        <td data-label="Result"><span class="history-result" data-tone="<?= e($tone) ?>"><?= e($label) ?></span></td>
        <td data-label="By"><?= e($r['user']) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
  $pages = (int) ceil($total / ScanService::HISTORY_PAGE);
  $link = fn (int $p) => url('settings?' . http_build_query(['tab' => 'history'] + $filters + ['page' => $p]));
?>
<p class="history-pages text-xs text-muted">
  <?= count($rows) ?> of <?= $total ?> scans
<?php if ($pages > 1): ?>
  · <?php if ($page > 1): ?><a href="<?= e($link($page - 1)) ?>">‹ Newer</a><?php endif; ?>
  Page <?= $page ?> of <?= $pages ?>
  <?php if ($page < $pages): ?><a href="<?= e($link($page + 1)) ?>">Older ›</a><?php endif; ?>
<?php endif; ?>
</p>
<?php endif; ?>
<?php endif; ?>
</div><?php // .settings-pane ?>
</div><?php // .settings-layout ?>

<script>
  // A switch, a role or a filter saves or shows at once (plain form posts and gets, no other script).
  for (const form of document.querySelectorAll('form[data-autosubmit]')) form.addEventListener('change', () => form.submit());
  // Users -> Show: only the rows of the picked role; kept for the tab (sessionStorage) since a row change reloads the page
  const roleFilter = document.querySelector('#user_role_filter');
  const showRole = () => {
    for (const row of document.querySelectorAll('.user-list .user-row[data-role]')) row.hidden = roleFilter.value !== '' && row.dataset.role !== roleFilter.value;
    sessionStorage.setItem('plan_board_user_role', roleFilter.value);
  };
  if (roleFilter) {
    roleFilter.value = sessionStorage.getItem('plan_board_user_role') ?? '';
    if (roleFilter.selectedIndex < 0) roleFilter.value = ''; // a role with no users any more
    roleFilter.addEventListener('change', showRole);
    showRole();
  }
  // Machine log -> page numbers: 10 rows a page per run table; ‹ › step one page
  document.querySelectorAll('.log-pages').forEach((nav) => {
    const box = nav.closest('.history');
    const nums = [...nav.querySelectorAll('[data-go]')];
    let page = 1;
    const show = (p) => {
      page = Math.max(1, Math.min(nums.length, p));
      box.querySelectorAll('tr[data-page]').forEach((tr) => { tr.hidden = Number(tr.dataset.page) !== page; });
      nums.forEach((b) => (Number(b.dataset.go) === page ? b.setAttribute('aria-current', 'page') : b.removeAttribute('aria-current')));
      nav.querySelector('[data-step="-1"]').disabled = page === 1;
      nav.querySelector('[data-step="1"]').disabled = page === nums.length;
    };
    nav.addEventListener('click', (e) => {
      const b = e.target.closest('button');
      if (b) show(b.dataset.go ? Number(b.dataset.go) : page + Number(b.dataset.step));
    });
  });
  // Lab -> Plan + scans: "of 48 machines · 24 not scanned" from the checked lines; too many = a red note (the server caps it too)
  const testRest = document.querySelector('#test_rest');
  const testCount = () => {
    const total = [...document.querySelectorAll('input[name="lines[]"]:checked')].reduce((n, c) => n + Number(c.dataset.machines), 0);
    const used = Number(document.querySelector('#test_mismatch').value || 0) + Number(document.querySelector('#test_same').value || 0);
    testRest.textContent = used > total ? `Only ${total} machines in the picked lines: lower the numbers.` : `${total} machines · ${total - used} not scanned`;
    testRest.classList.toggle('plan-error', used > total);
  };
  if (testRest) { document.querySelector('form[action$="test/create"]').addEventListener('input', testCount); testCount(); }
  // Lab -> the shift chip: picking now / next reloads the Lab on that shift
  document.querySelector('#lab_shift')?.addEventListener('change', (e) => e.target.form.submit());
  // Lab -> Clear: ask on the page first, then the real submit button
  const clearAsk = document.querySelector('#test_clear_ask');
  const clearConfirm = document.querySelector('#test_clear_confirm');
  clearAsk?.addEventListener('click', () => { clearAsk.hidden = true; clearConfirm.hidden = false; clearConfirm.querySelector('[type="submit"]').focus(); });
  document.querySelector('#test_clear_cancel')?.addEventListener('click', () => { clearConfirm.hidden = true; clearAsk.hidden = false; clearAsk.focus(); });
  // Lab -> tile 01 opens the Plan + scans form; the console shows its newest line (option A, 2026-11-24)
  // (and tile 05 the Sack types counts); one panel open at a time
  // Sound check: plays the alert sound here; a blocked or missing file says so on the tile
  document.querySelector('#lab_sound')?.addEventListener('click', (ev) => {
    const tile = ev.currentTarget, what = tile.querySelector('.lab-test-what'), was = what.dataset.was ??= what.textContent;
    new Audio(tile.dataset.src).play().then(() => { what.textContent = 'Playing…'; setTimeout(() => { what.textContent = was; }, 2500); })
      .catch(() => { what.textContent = 'Could not play. Check the speaker.'; });
  });
  const labTiles = [...document.querySelectorAll('.lab-test[aria-controls]')];
  labTiles.forEach((tile) => tile.addEventListener('click', () => {
    const open = tile.getAttribute('aria-expanded') !== 'true';
    labTiles.forEach((t) => { t.setAttribute('aria-expanded', 'false'); document.getElementById(t.getAttribute('aria-controls')).hidden = true; });
    const panel = document.getElementById(tile.getAttribute('aria-controls'));
    panel.hidden = !open;
    tile.setAttribute('aria-expanded', String(open));
    if (open) panel.querySelector('input:not([type="hidden"])').focus();
  }));
  // Sack types: "3 sacks" from the three numbers; none = a red note (the server refuses it too)
  const sacksForm = document.querySelector('#lab_sacks');
  const sacksTotal = () => {
    const n = [...sacksForm.querySelectorAll('input[type="number"]')].reduce((sum, i) => sum + Math.max(0, Math.min(5, Number(i.value) || 0)), 0);
    const note = document.querySelector('#lab_sacks_total');
    note.textContent = n ? `${n} ${n === 1 ? 'sack' : 'sacks'}` : 'Pick at least one sack.';
    note.classList.toggle('plan-error', !n);
  };
  if (sacksForm) { sacksForm.addEventListener('input', sacksTotal); sacksTotal(); }
  const labConsole = document.querySelector('#lab_console');
  if (labConsole) labConsole.scrollTop = labConsole.scrollHeight;
  // General -> Alert sound: Play the sound picked in the dropdown (before or after saving it)
  const soundPick = document.querySelector('#alert_sound');
  document.querySelector('#sound_play')?.addEventListener('click', () => { new Audio(soundPick.selectedOptions[0].dataset.url).play().catch(() => {}); });
</script>
