<?php
// Settings (the user 2026-12-10): the super admin sees every tab; a sub admin of Admin: Users (any user), Alerts,
// Approvals (Masterlist); a sub admin of Planner: Approvals (4M); an Admin of MH: Users (MH, Logistics, Admin of MH). $tabs = from the controller.
$tabs = array_intersect_key(['general' => 'General', 'users' => 'Users', 'alerts' => 'Alerts', 'approvals' => 'Approvals', 'data' => 'Data', 'test' => 'Lab'], array_flip($tabs));
$roleNames = User::ROLE_NAMES; // 'scanner' only shows on the old scanner account's own row (2026-12-04)
$newRoles = array_intersect_key($roleNames, array_flip(User::NEW_ROLES));
$addRoles = array_intersect_key($newRoles, array_flip($addRoles)); // from the controller: what this admin may give (2026-12-10)
if (!empty($railMode) && isset($addRoles['admin'])) { $addRoles['admin'] = 'Admin of MH'; } // the Stock rail's Users: its admins are Admins of MH
// The employee ID is the login (no password), so the list shows only its last 4 characters.
// the initials and name of who did it, in the tables of Alerts and Approvals (2026-12-08)
$who = who_badge(...);
// "1–10 of 15 ‹ 1 ›" on top of those tables; $pageNo, not $page: render() uses that name for the view
$pager = function (int $total, Closure $link, string $noun) use (&$pageNo): string {
    $pages = (int) ceil($total / ScanService::ALERTS_PAGE);
    $first = ($pageNo - 1) * ScanService::ALERTS_PAGE;
    $arrow = fn (bool $on, int $to, string $mark, string $label) => $on ? '<a href="' . e($link($to)) . '" aria-label="' . $label . '">' . $mark . '</a>' : '<span aria-hidden="true">' . $mark . '</span>';
    $shown = $first < $total ? ($first + 1) . '–' . min($total, $first + ScanService::ALERTS_PAGE) . ' of ' . $total : '0 ' . $noun;

    return '<nav class="table-pager text-xs text-muted" aria-label="Pages"><span>' . $shown . '</span>' . $arrow($pageNo > 1, $pageNo - 1, '‹', 'Newer')
        . '<span aria-current="page">' . $pageNo . '</span>' . $arrow($pageNo < $pages, $pageNo + 1, '›', 'Older') . '</nav>';
};
$masked = fn (string $id) => strlen($id) > 4 ? '•••• ' . substr($id, -4) : $id;
?>
<?php // Header option A (the user, 2026-11-23, after a reference picture): title + one line, a small "✓ Saved" instead of the
// green box after a save. Errors keep the alert box. The search was removed (the user, 2026-12-04).
$savedMark = $alertType === 'success';
?>
<?php // the rail of the Plan or Stock pages here too (the user 2026-12-10): Settings active, or the one tab of /planner/approvals and /stock/users ?>
<div class="teams-page">
<?php $railActive = $railMode ? $tab : 'settings'; require __DIR__ . '/../partials/' . (($railMode ? $tab !== 'users' : Auth::inArea('planner')) ? 'plan' : 'stock') . '-rail.php'; ?>
<div class="teams-main">
<div class="settings-head">
  <div>
    <h1 class="page-title"><?= $railMode ? e($tabs[$tab]) : 'Settings' ?></h1>
    <p class="text-sm text-muted"><?= !$railMode ? 'The switches, users, alerts and tools of the system.' : ($tab === 'users' ? 'The MH, Logistics and Admin of MH accounts.' : 'Runs on a machine their part is not registered for (4M).') ?></p>
  </div>
  <div class="settings-head-tools">
<?php if ($savedMark): // a toast, like the Plan's Copy result (the user 2026-12-10: "bakit hindi naka toast"): slides up, gone after 4 s or a tap ?>
    <div class="toast is-success" role="status" id="saved_toast">✓ <?= e($alertMessage) ?></div>
    <script>
      (() => {
        const t = document.getElementById('saved_toast');
        const u = new URL(location.href); // drop ?msg= so a reload does not show the toast again (the user 2026-12-10)
        u.searchParams.delete('msg');
        history.replaceState(history.state, '', u);
        document.body.append(t);
        const hide = () => { t.classList.remove('is-open'); setTimeout(() => t.remove(), 260); };
        t.addEventListener('click', hide);
        requestAnimationFrame(() => requestAnimationFrame(() => t.classList.add('is-open')));
        setTimeout(hide, 4000);
      })();
    </script>
<?php endif; ?>
  </div>
</div>

<?php // Teams Settings look (option A, the user 2026-12-04): a category list with icons on the left, the tab on the right; a row of chips on a phone
$tabIcons = [
    'general'   => '<path d="M4 6h8M16 6h4M4 12h2M10 12h10M4 18h10M18 18h2"/><circle cx="14" cy="6" r="2"/><circle cx="8" cy="12" r="2"/><circle cx="16" cy="18" r="2"/>',
    'users'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
    'alerts'    => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    'approvals' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
    'data'      => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
    'test'      => '<path d="M9 3h6M10 3v6L5 19a1 1 0 0 0 .9 1.5h12.2A1 1 0 0 0 19 19l-5-10V3"/>',
];
?>
<?php if (!$railMode): ?>
<div class="settings-layout">
<nav class="settings-nav" aria-label="Settings">
<?php foreach ($tabs as $key => $label): ?>
  <a href="<?= e(url('settings?tab=' . $key)) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $tabIcons[$key] ?></svg><?= e($label) ?><?php if ($key === 'approvals' && $pendingCount > 0): ?> <span class="tab-count" aria-label="<?= $pendingCount ?> waiting"><?= $pendingCount ?></span><?php elseif ($key === 'general' && SettingsController::mailFailing()): ?> <span class="tab-count" aria-label="Emails are failing">1</span><?php endif; ?></a>
<?php endforeach; ?>
</nav>
<div class="settings-pane">
<?php endif; ?>

<?php if (!$savedMark) { require __DIR__ . '/../components/alert.php'; } ?>

<?php if ($tab === 'general'): ?>
<h2 class="settings-title">General</h2>
<p class="text-sm text-muted settings-sub">How the Dashboard and the Machine board work. A change is saved at once.</p>
<?php if ($mailProblem = MailJobs::lastProblem()) { require __DIR__ . '/../partials/mail-problem.php'; } // the automatic emails are failing: here in General, not on every page (the user 2026-12-11) ?>
<?php // option A (the user, 2026-12-04): Teams rows, grouped under a small heading, the name and help on the left and the control on the right ?>
<form class="settings-rows" method="post" action="<?= e(url('settings')) ?>" data-autosubmit>
  <?= csrf_field() ?>
  <p class="set-group">Machine board</p>
  <div class="card set-card"><?php // each group in its own card (the user, 2026-12-04: "Gawin mo tong Card") ?>
  <div class="set-row" id="set_card_view">
    <div class="set-label"><b><label for="board_card_view">Enlarge a card on click</label></b><span>On the Dashboard and the TV board (/board), a click on a machine opens it large. Target and Mats show only there.</span></div>
    <div class="set-control"><input class="switch" type="checkbox" role="switch" id="board_card_view" name="board_card_view" value="1"<?= $cardView ? ' checked' : '' ?>></div>
  </div>
  <div class="set-row" id="set_planned_by">
    <div class="set-label"><b><label for="board_planned_by">Planned by</label></b><span>On the Dashboard and the TV board (/board), the planner of the line under Last shift on each card.</span></div>
    <div class="set-control"><input class="switch" type="checkbox" role="switch" id="board_planned_by" name="board_planned_by" value="1"<?= ($plannedBy ?? true) ? ' checked' : '' ?>></div>
  </div>
  <div class="set-row" id="set_no_output">
    <div class="set-label"><b><label for="board_no_output">No output yet</label></b><span>On the Dashboard and the TV board, "Running · no output yet" when the IT Operator put the part on the machine with No output and no box is packed yet. Turn it off if it shows wrong.</span></div>
    <div class="set-control"><input class="switch" type="checkbox" role="switch" id="board_no_output" name="board_no_output" value="1"<?= ($noOutput ?? true) ? ' checked' : '' ?>></div>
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
  <div class="set-row" id="set_plan_calendar">
    <div class="set-label"><b><label for="plan_calendar">Calendar header</label></b><span>The top of the Plan page: the day in the middle with arrows, Day / Night on the left. Off: the old header (Plan, the date, then the pickers).</span></div>
    <div class="set-control"><input class="switch" type="checkbox" role="switch" id="plan_calendar" name="plan_calendar" value="1"<?= AppSettings::on('plan_calendar') ? ' checked' : '' ?>></div>
  </div>
  <div class="set-row" id="set_plan_signoff">
    <div class="set-label"><b><label for="plan_signoff">Plan sign-off</label></b><span>The admins whose Admin of is Planner (Settings → Users) verify the plan on the Sheet preview, a planner receives it, and their names go in the Excel. Off: no Sign-off card, the cells stay empty to sign on paper.</span></div>
    <div class="set-control"><input class="switch" type="checkbox" role="switch" id="plan_signoff" name="plan_signoff" value="1"<?= $planSignoff ? ' checked' : '' ?>></div>
  </div>
  <div class="set-row" id="set_plan_copy_date">
    <div class="set-label"><b><label for="plan_copy_date">Copy from any date</label></b><span>On the Plan, Copy also has "Pick a date": the planner picks the date and shift to copy from, for example Friday's plan on a Monday. Off: only the 2 shifts before.</span></div>
    <div class="set-control"><input class="switch" type="checkbox" role="switch" id="plan_copy_date" name="plan_copy_date" value="1"<?= $copyDate ? ' checked' : '' ?>></div>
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
$statuses = require __DIR__ . '/../../app/Config/machine_statuses.php'; // the Excel's status colours
$chips = ['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'];
// what each list can change to: Waiting -> both, Approved -> Reject, Rejected -> Approve
$moves = ['pending' => ['approved' => 'Approve', 'rejected' => 'Reject'], 'approved' => ['rejected' => 'Reject'], 'rejected' => ['approved' => 'Approve']][$show];
$btn = fn (string $status) => $status === 'approved' && $show === 'pending' ? 'btn btn-sm' : 'btn btn-sm btn-outline';
?>
<?php $apTabs = $can4m && $masterlistRequests; $mlWaiting = count(array_filter($masterlistRequests, fn (array $r) => $r['status'] === 'pending')); // two tabs, so the Masterlist requests are not far down the page (design A, the user 2026-12-17) ?>
<?php if ($apTabs): ?>
<span class="apple-seg ap-tabs" role="radiogroup" aria-label="List"><label><input type="radio" name="ap" value="4m" checked><span>4M runs · <?= (int) ($counts['pending'] ?? 0) ?></span></label><label><input type="radio" name="ap" value="ml"><span>Masterlist requests · <?= $mlWaiting ?></span></label></span>
<?php endif; ?>
<?php if ($can4m): ?>
<div data-ap="4m">
<?php endif; ?>
<?php if ($can4m): // 4M: the super admin and the sub admins of Planner and of Admin (2026-12-15) ?>
<p class="text-sm text-muted">Parts planned or scanned on a machine they are not registered for (production monitoring). Such a run still shows on the Dashboard, but it is left out of the Excel until it is approved. Approve to count the part as registered for that machine in this system only; engineering still has to register it in production monitoring.</p>
<div class="card history table-card">
<?php $apLink = fn (array $q) => url(($railMode ? 'planner/approvals?' : 'settings?') . http_build_query(($railMode ? [] : ['tab' => 'approvals']) + $q)); ?>
<form class="table-bar" method="get" action="<?= e(url($railMode ? 'planner/approvals' : 'settings')) ?>">
<?php if (!$railMode): ?>
  <input type="hidden" name="tab" value="approvals">
<?php endif; ?>
  <input type="hidden" name="show" value="<?= e($show) ?>">
  <nav class="approval-chips" aria-label="Show">
<?php foreach ($chips as $key => $label): ?>
    <a class="approval-chip" href="<?= e($apLink(['show' => $key] + ($q === '' ? [] : ['q' => $q]))) ?>"<?= $show === $key ? ' aria-current="true"' : '' ?>><?= e($label) ?> <span><?= (int) $counts[$key] ?></span></a>
<?php endforeach; ?>
  </nav>
  <span class="search-field approval-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg><input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search machine or part" aria-label="Search machine or part"></span><?php // right after the chips, with a search icon (the user 2026-12-10) ?>
  <?= $pager($total, fn (int $p) => $apLink(['show' => $show, 'page' => $p] + ($q === '' ? [] : ['q' => $q])), 'requests') ?>
</form>
<?php if (!$requests): ?>
<p class="text-sm text-muted table-empty"><?= $q !== '' ? 'Nothing matches "' . e($q) . '".' : ['pending' => 'Nothing is waiting.', 'approved' => 'Nothing approved yet.', 'rejected' => 'Nothing rejected yet.'][$show] ?></p>
<?php else: ?>
<form class="approval-table" method="post" action="<?= e(url('settings/approvals/decide')) ?>" id="approval_form">
  <?= csrf_field() ?>
<?php if ($railMode): ?>
  <input type="hidden" name="from" value="planner">
<?php endif; ?>
  <input type="hidden" name="show" value="<?= e($show) ?>">
  <div class="ap-list"><?php $day = null; // a Teams-style list by day, plain status text (design A, the user 2026-12-17) ?>
<?php foreach ($requests as $a): $id = (int) $a['id']; $run = $a['run']; $at = strtotime((string) ($show === 'pending' ? $a['last_scan_at'] : $a['decided_at'])); ?>
<?php if ($day !== date('Y-m-d', $at)): $day = date('Y-m-d', $at); ?>
    <h4 class="ap-day"><?= e(date('l, F j', $at)) ?></h4>
<?php endif; ?>
    <article class="ap-row">
      <input type="checkbox" name="ids[]" value="<?= $id ?>" aria-label="Select <?= e($a['machine_code'] . ' ' . $a['part_code']) ?>">
      <b class="load-tile"><?= e($a['machine_code']) ?></b>
      <div class="ap-body">
        <b><?= $part($a) ?></b>
        <p class="text-xs text-muted">Asked by <?= e($a['requested_name']) ?> · <?= $when($a['last_scan_at']) ?> · <?= (int) $a['scans'] ?> time<?= (int) $a['scans'] === 1 ? '' : 's' ?><?= $show === 'pending' ? '' : ' · ' . e($chips[$show] . ' by ' . ($a['decided_name'] ?? '')) . ' ' . $when($a['decided_at']) ?></p>
      </div>
      <div class="ap-status"><?php if (!$run): ?><span class="text-muted">Not on the plan</span><?php else: ?><span class="status-chip ap-chip" style="background: <?= e($statuses[$run['status']]['color'] ?? '#FFFFFF') ?>"><?= $run['status'] === 'four_m' ? '4M' : e((string) $run['status_name']) ?></span><span class="text-xs text-muted"><?= $run['status'] === 'four_m' ? '' : 'not 4M · ' ?><?= e(date('M j', strtotime((string) $run['plan_date'])) . ' ' . ucfirst((string) $run['shift'])) ?></span><?php endif; ?></div>
      <div class="ap-actions"><?php foreach ($moves as $status => $label): ?><button class="<?= $btn($status) ?>" type="submit" name="pick" value="<?= $id ?>|<?= $status ?>"><?= $label ?></button><?php endforeach; ?></div>
    </article>
<?php endforeach; ?>
  </div>
  <div class="approval-bulk">
    <label class="ap-all text-sm"><input type="checkbox" id="approval_all"> Select all</label>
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
</div>
<?php endif; ?>
<?php if ($can4m): ?>
</div>
<?php endif; ?>
<?php if ($masterlistRequests): // Plan -> Masterlist requests (2026-12-04): a planner's new part + mold, or material change; the super admin and the sub admins of Admin decide ?>
<div data-ap="ml">
<?php if (!$apTabs): ?><h3 class="set-group">Masterlist requests</h3><?php endif; ?>
<p class="text-sm text-muted">A planner asked to add a part + mold to the Masterlist, or to change a part's material. Approve adds the row (and links its material in molding_resin.part_resins when the part has none, so it is on the Plan) or writes the new material for every mold of the part. Until then nothing changes.</p>
<div class="card history table-card"><?php // inside one card with its bar, like the 4M list (the user 2026-12-10) ?>
<div class="table-bar"><span class="apple-seg" role="radiogroup" aria-label="Show"><?php foreach (['waiting' => 'Waiting', 'history' => 'History'] as $k => $name): ?><label><input type="radio" name="req_show" value="<?= $k ?>"<?= $k === 'waiting' ? ' checked' : '' ?>><span><?= $name ?></span></label><?php endforeach; ?></span><span class="text-xs text-muted" id="req_count" role="status"></span><?php // the list scrolls, no pages (the user 2026-12-17) ?></div>
<form class="approval-table" method="post" action="<?= e(url('settings/approvals/masterlist')) ?>">
  <?= csrf_field() ?>
  <div id="req_list" tabindex="0" aria-label="Masterlist requests" data-decided="<?= (int) $masterlistDecided ?>">
<?php foreach ($masterlistRequests as $c): $waits = $c['status'] === 'pending'; $add = $c['kind'] === 'add'; $d = $add ? (array) json_decode((string) $c['data'], true) : []; // one card each: what changed is in sight (design A, the user 2026-12-17)
      $change = $add ? MasterlistRequests::addChange($c, $d) : [(int) $c['old_resin_id'], (int) $c['new_resin_id']];
      $problems = $add && $waits ? MasterlistRequests::addProblems($d) : []; $blocked = in_array('error', array_column($problems, 0), true); // checked before Approve (2026-12-10)
      $undo = $c['status'] === 'approved' && array_key_exists('snapshot', $c) && (!$add || json_decode((string) $c['snapshot'], true) !== null); ?>
    <details class="req-card" data-show="<?= $waits ? 'waiting' : 'history' ?>" open>
      <summary class="req-head">
        <span class="status-chip <?= $add ? 'is-new' : 'is-edit' ?>"><?= $add ? 'New part' : 'Edited material' ?></span>
        <b><?= e($c['part_code']) ?><?= $add ? ' #' . (int) $c['mold'] . ($c['extra'] !== '' ? ' ' . e($c['extra']) : '') : '' ?><?= $c['part_name'] ? ' · ' . e($c['part_name']) : '' ?></b>
        <span class="req-short"><?= $change ? e(MasterlistRequests::name($change[0])) . ' → ' . e(MasterlistRequests::name($change[1])) : e((string) ($d['material'] ?? '')) ?></span>
        <span class="req-state"><?= $waits ? 'Waiting' : e(ucfirst($c['status'])) ?> · <?= e(date('M j', strtotime((string) ($c['decided_at'] ?? $c['requested_at'])))) ?></span>
      </summary>
      <dl class="req-box">
        <dt>Material</dt>
<?php if ($change): ?>
        <dd><del><?= e(MasterlistRequests::name($change[0])) ?></del> → <ins><?= e(MasterlistRequests::name($change[1])) ?></ins> <span class="text-muted">· every mold of this part</span></dd>
<?php else: ?>
        <dd><ins><?= e((string) (($d['material'] ?? '') ?: '—')) ?></ins></dd>
<?php endif; ?>
<?php if ($add): ?>
        <dt>Cavity · PW · RW</dt><dd><?= e(implode(' · ', array_map(fn ($k) => (string) (($d[$k] ?? '') ?: '—'), ['cavity', 'pw', 'rw']))) ?></dd>
        <dt>Machines</dt><dd><?= e((string) (($d['machines'] ?? '') ?: 'none')) ?></dd>
<?php endif; ?>
      </dl>
<?php if ($add && $waits): ?>
      <ul class="add-check"><?php if (!$problems): ?><li data-tone="ok">✓ Ready to add</li><?php endif; ?><?php foreach ($problems as [$level, $text]): ?><li data-tone="<?= $level ?>"><?= $level === 'error' ? '✗' : '!' ?> <?= e($text) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
      <p class="req-meta text-xs text-muted">Asked by <?= e((string) $c['requested_name']) ?> · <?= $when($c['requested_at']) ?> · <?= $waits ? 'Waiting' : e(['approved' => 'Approved', 'rejected' => 'Rejected', 'undone' => 'Undone'][$c['status']] . ' by ' . $c['decided_name']) . ' · ' . $when($c['decided_at']) ?></p>
      <span class="req-actions"><?php if ($waits): ?><button class="btn btn-sm" type="submit" name="pick" value="<?= (int) $c['id'] ?>|approved"<?= $blocked ? ' disabled title="Fix the red problem first (or Reject)"' : '' ?>>Approve</button><button class="btn btn-sm btn-outline" type="submit" name="pick" value="<?= (int) $c['id'] ?>|rejected">Reject</button><?php elseif ($undo): ?><button class="btn btn-sm btn-outline" type="submit" name="pick" value="<?= (int) $c['id'] ?>|undone" data-confirm="<?= e($add ? "Undo this New part? {$c['part_code']} #{$c['mold']} leaves the Masterlist (its Cavity, PW, RW and Machines with it). Runs already planned keep their own material." : "Undo? {$c['part_code']} goes back to " . MasterlistRequests::name((int) $c['old_resin_id']) . ' for every mold.') ?>">↶ Undo</button><?php endif; ?></span>
    </details>
<?php endforeach; ?>
  </div>
  <p class="req-more-note text-xs text-muted" id="req_next" hidden></p>
  <p class="text-sm text-muted table-empty" id="req_none" hidden>Nothing is waiting.</p>
</form>
</div>
</div>
<script>
  // Masterlist requests: Waiting (the default) or History, one scrolling list; History gets 10 more near the bottom
  {
    const list = document.querySelector('#req_list');
    const none = document.querySelector('#req_none');
    const count = document.querySelector('#req_count');
    const next = document.querySelector('#req_next');
    const show = () => document.querySelector('[name="req_show"]:checked').value;
    const decided = Number(list.dataset.decided);
    let page = 1;
    let busy = false;
    const draw = () => {
      let n = 0;
      for (const row of list.children) if (!(row.hidden = row.dataset.show !== show())) n++;
      count.textContent = show() === 'history' && n < decided ? n + ' of ' + decided : n + (n === 1 ? ' request' : ' requests');
      next.hidden = show() !== 'history' || n >= decided;
      next.textContent = 'Scroll for more · ' + n + ' of ' + decided;
      none.hidden = n > 0;
      none.textContent = show() === 'waiting' ? 'Nothing is waiting.' : 'Nothing decided yet.';
    };
    const more = async () => {
      if (busy || show() !== 'history' || list.querySelectorAll('[data-show="history"]').length >= decided
        || list.scrollTop + list.clientHeight < list.scrollHeight - 200) return;
      busy = true;
      next.textContent = 'Loading more…';
      try {
        const url = new URL(location.href);
        url.searchParams.set('tab', 'approvals');
        url.searchParams.set('req', page + 1);
        const res = await fetch(url, { headers: { 'X-Requested-With': 'fetch' } });
        if (!res.ok || res.redirected) throw new Error('not loaded');
        const rows = new DOMParser().parseFromString(await res.text(), 'text/html').querySelectorAll('#req_list > [data-show="history"]');
        if (!rows.length) { next.hidden = true; return; }
        page++;
        list.append(...rows);
        busy = false;
        draw();
        more();
      } catch { next.textContent = 'Could not load more. Scroll again.'; } finally { busy = false; }
    };
    for (const radio of document.querySelectorAll('[name="req_show"]')) radio.addEventListener('change', () => { draw(); list.scrollTop = 0; more(); });
    list.addEventListener('scroll', more, { passive: true });
    draw();
  }
</script>
<script>
  // Masterlist requests: Undo asks first
  document.querySelector('#req_list').addEventListener('click', (e) => {
    const button = e.target.closest('[data-confirm]');
    if (button && !confirm(button.dataset.confirm)) e.preventDefault();
  });
</script>
<?php endif; ?>
<?php if ($apTabs): ?>
<script>
  // Approvals tabs: the picked one is remembered (a decision reloads the page); a 4M link with ?show / ?q opens 4M
  {
    const tabs = [...document.querySelectorAll('[name="ap"]')];
    const pick = (value) => {
      for (const t of tabs) t.checked = t.value === value;
      for (const part of document.querySelectorAll('[data-ap]')) part.hidden = part.dataset.ap !== value;
      sessionStorage.setItem('plan_board_approvals', value);
    };
    for (const t of tabs) t.addEventListener('change', () => pick(t.value));
    const query = new URLSearchParams(location.search);
    pick(query.has('show') || query.has('q') || query.has('page') ? '4m' : sessionStorage.getItem('plan_board_approvals') ?? <?= json_encode($mlWaiting && !($counts['pending'] ?? 0) ? 'ml' : '4m') ?>);
  }
</script>
<?php endif; ?>

<?php elseif ($tab === 'users'): ?>
<form class="card user-add" method="post" action="<?= e(url('settings/users/add')) ?>">
  <?= csrf_field() ?><?= $railMode ? '<input type="hidden" name="from" value="stock">' : '' ?>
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
<div class="card table-card user-table"><?php // a table on a wide screen, a card per user on a small one (the user, 2026-12-08) ?>
<div class="table-bar user-filter">
  <label class="text-xs text-muted" for="user_role_filter">Show</label>
  <select class="input" id="user_role_filter">
    <option value="">All roles (<?= count($users) ?>)</option>
<?php foreach ($roleNames as $value => $name): if (empty($roleCounts[$value])) continue; ?>
    <option value="<?= e($value) ?>"><?= e($name) ?> (<?= $roleCounts[$value] ?>)</option>
<?php endforeach; ?>
  </select>
  <input class="input user-search" type="search" id="user_search" placeholder="Search a name" aria-label="Search the users by name"><?php // the user 2026-12-11 ?>
</div>
<div class="user-list<?= $super ? ' with-sub' : '' ?>">
  <div class="user-row user-head text-xs text-muted" aria-hidden="true"><span>Name</span><span>Employee ID</span><span>Role</span><span>Active</span><?= $super ? '<span>Sub admin</span><span>Admin of</span>' : '' ?></div>
<?php foreach ($users as $u): $self = (int) $u['id'] === $me; $locked = !SettingsController::mayEdit($u); // 2026-12-10: by side ?>
  <form class="user-row<?= $u['is_active'] ? '' : ' is-off' ?>" data-role="<?= e($u['role']) ?>" method="post" action="<?= e(url('settings/users/update')) ?>"<?= $locked ? '' : ' data-autosubmit' ?>>
    <?= csrf_field() ?><?= $railMode ? '<input type="hidden" name="from" value="stock">' : '' ?>
    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
    <span class="text-sm user-name"><?= $who((string) $u['full_name']) ?><?= $self ? ' <span class="badge">You</span>' : '' ?></span>
    <span class="text-sm text-muted user-cell" data-label="Employee ID"><?= e($masked((string) $u['employee_id'])) ?></span>
    <span class="user-cell" data-label="Role"><select class="input" name="role" aria-label="Role of <?= e($u['full_name']) ?>"<?= $locked ? ' disabled' : '' ?>>
<?php foreach (($locked ? $roleNames : $addRoles + ($u['role'] === 'scanner' ? ['scanner' => 'Scanner'] : [])) as $value => $name): ?>
      <option value="<?= e($value) ?>"<?= $u['role'] === $value ? ' selected' : '' ?>><?= e($name) ?></option>
<?php endforeach; ?>
    </select></span>
    <span class="user-cell" data-label="Active"><input class="switch" type="checkbox" role="switch" name="active" value="1" aria-label="<?= e($u['full_name']) ?> can log in"<?= $u['is_active'] ? ' checked' : '' ?><?= $locked ? ' disabled' : '' ?>></span>
<?php if ($super): // the super admin chooses which admins are sub admins (a limited Settings); only on an admin row ?>
<?php if ($u['role'] === 'admin' && !$self): ?>
    <span class="user-cell" data-label="Sub admin"><input class="switch" type="checkbox" role="switch" name="sub" value="1" aria-label="<?= e($u['full_name']) ?> is a sub admin"<?= in_array((int) $u['id'], $subAdmins, true) ? ' checked' : '' ?>></span>
<?php else: ?>
    <span></span>
<?php endif; ?>
<?php // "Admin of" (the user 2026-12-01 and 2026-12-10): Planner / MH / Admin, sub admins too; Planner verifies the plan. Not on the super admin. ?>
<?php if ($u['role'] === 'admin' && !$self): $side = $adminSides[(int) $u['id']] ?? ''; ?>
    <span class="user-cell" data-label="Admin of"><select class="input" name="side" aria-label="<?= e($u['full_name']) ?> is admin of"><?php // a dropdown like Role (the user, 2026-12-04; was a segmented pick) ?>
<?php foreach (['' => 'Not set', 'planner' => 'Planner', 'mh' => 'MH', 'admin' => 'Admin'] as $value => $name): ?>
      <option value="<?= $value ?>"<?= $side === $value ? ' selected' : '' ?>><?= $name ?></option>
<?php endforeach; ?>
    </select></span>
<?php else: ?>
    <span></span>
<?php endif; ?>
<?php endif; ?>
  </form>
<?php endforeach; ?>
</div>
</div>
<p class="text-xs text-muted">No delete: a user who left is turned off, so old scans and notes keep the name. A change applies at once.</p>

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
<?php if (isset($emailLines)): // Email (super admin; grid C, the user 2026-12-10): receivers down, lines across, one check each ?>
<form class="card email-card" method="post" action="<?= e(url('settings/alerts/email')) ?>" id="email_form">
  <?= csrf_field() ?>
  <div class="set-row">
    <div class="set-label"><b><label for="alert_email">Alert email</label></b><span>Sent once when a machine is Different from plan, to the receivers of its line.<?= $emailReady ? '' : ' Not set up yet: the MAIL_* keys of .env are empty.' ?></span></div>
    <div class="set-control"><input class="switch" type="checkbox" role="switch" id="alert_email" name="alert_email" value="1"<?= $emailOn ? ' checked' : '' ?>></div>
  </div>
<?php if ($receivers === null): ?>
  <p class="text-sm text-muted">Run database/migrations/045_alert_email_receivers.sql first.</p>
<?php else: ?>
  <div class="email-scroll">
  <table class="email-grid">
    <thead><tr><th>Receiver</th>
<?php foreach ($emailLines as $name): ?>
      <th title="<?= e($name) ?>"><?= e(preg_replace('/^Line\s*/i', 'L', $name)) ?></th>
<?php endforeach; ?>
      <th><span class="sr-only">Remove</span></th></tr></thead>
    <tbody id="email_rows">
<?php foreach ($receivers as $i => $rc): ?>
      <tr>
        <td class="email-who"><input type="hidden" name="r[<?= $i ?>][email]" value="<?= e($rc['email']) ?>"><?= e($rc['email']) ?></td>
<?php foreach ($emailLines as $id => $name): ?>
        <td><input type="checkbox" name="r[<?= $i ?>][lines][]" value="<?= (int) $id ?>" aria-label="<?= e($rc['email'] . ', ' . $name) ?>"<?= in_array((int) $id, $rc['lines'], true) ? ' checked' : '' ?>></td>
<?php endforeach; ?>
        <td><button class="btn btn-ghost btn-sm" type="button" data-remove aria-label="Remove <?= e($rc['email']) ?>">✕</button></td>
      </tr>
<?php endforeach; ?>
      <tr class="email-none"<?= $receivers ? ' hidden' : '' ?>><td colspan="<?= count($emailLines) + 2 ?>" class="text-muted">No receivers yet. Add an email below.</td></tr>
    </tbody>
  </table>
  </div>
  <div class="email-add">
    <input class="input" type="email" id="email_new" placeholder="name@trc-ph.com" aria-label="New receiver email">
    <button class="btn btn-outline btn-sm" type="button" id="email_add">Add</button>
    <span class="email-actions">
      <button class="btn btn-outline btn-sm" type="submit" name="do" value="test" formnovalidate title="Sends the newest real Different from plan alert (up to 1 week back) to the saved receivers">Send a test</button>
      <button class="btn btn-outline btn-sm" type="submit" name="do" value="test_plan" formnovalidate title="Sends the newest shift's plan Excel (up to 1 week back) to the saved receivers now, even before it is Verified">Send a test plan</button>
      <button class="btn btn-outline btn-sm" type="submit" name="do" value="test_loaded" formnovalidate title="Sends the Loaded Excel of the newest shift with sacks loaded (up to 1 week back) to the saved receivers now">Send a test Loaded</button>
      <button class="btn btn-sm" type="submit">Save</button>
    </span>
  </div>
  <p class="text-xs text-muted" id="email_hint">A new receiver gets every line checked; uncheck the lines they do not need, then Save.</p>
<?php endif; ?>
</form>
<script>
(() => {
  const rows = document.querySelector('#email_rows');
  if (!rows) return;
  const lines = <?= json_encode(array_map('strval', array_keys($emailLines)), JSON_HEX_TAG) ?>;
  const names = <?= json_encode(array_values($emailLines), JSON_HEX_TAG) ?>;
  const input = document.querySelector('#email_new');
  const hint = document.querySelector('#email_hint');
  const tip = hint.textContent;
  const none = rows.querySelector('.email-none');
  let next = rows.querySelectorAll('tr:not(.email-none)').length;
  const add = () => {
    const email = input.value.trim().toLowerCase();
    const taken = [...rows.querySelectorAll('input[type=hidden]')].some((h) => h.value === email);
    if (!input.checkValidity() || !email || taken) {
      hint.textContent = taken ? 'That email is already in the list.' : 'Type a full email address, like name@trc-ph.com.';
      hint.classList.add('is-error');
      input.focus();
      return;
    }
    const i = next++;
    const tr = document.createElement('tr');
    const who = tr.insertCell();
    who.className = 'email-who';
    const h = Object.assign(document.createElement('input'), { type: 'hidden', name: `r[${i}][email]`, value: email });
    who.append(h, email);
    lines.forEach((id, k) => {
      const c = Object.assign(document.createElement('input'), { type: 'checkbox', name: `r[${i}][lines][]`, value: id, checked: true });
      c.setAttribute('aria-label', `${email}, ${names[k]}`);
      tr.insertCell().append(c);
    });
    const x = Object.assign(document.createElement('button'), { type: 'button', className: 'btn btn-ghost btn-sm', textContent: '✕' });
    x.dataset.remove = '';
    x.setAttribute('aria-label', `Remove ${email}`);
    tr.insertCell().append(x);
    rows.insertBefore(tr, none);
    none.hidden = true;
    input.value = '';
    hint.textContent = 'Added. Save to keep it.';
    hint.classList.remove('is-error');
  };
  document.querySelector('#email_add').addEventListener('click', add);
  input.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); add(); } });
  input.addEventListener('input', () => { hint.textContent = tip; hint.classList.remove('is-error'); });
  rows.addEventListener('click', (e) => {
    const x = e.target.closest('[data-remove]');
    if (!x) return;
    x.closest('tr').remove();
    none.hidden = rows.querySelectorAll('tr:not(.email-none)').length > 0;
    hint.textContent = 'Removed. Save to keep it.';
  });
})();
</script>
<?php endif; ?>
<?php // Alerts (a table, the user 2026-12-08; were cards): every "not same" scan and the other alerts, Plan next to Actual. ?>
<?php
$link = fn (int $p) => url('settings?' . http_build_query(['tab' => 'alerts'] + $filters + ['page' => $p]));
?>
<div class="card history table-card">
<div class="table-bar">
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
  <noscript><button class="btn btn-sm" type="submit">Show</button></noscript>
</form>
  <?= $pager($total, $link, 'alerts') ?>
</div>

<?php if (!$rows): ?>
<p class="text-sm text-muted table-empty">No alerts for these filters: every scan was the same as the plan.</p>
<?php else: ?>
  <table class="history-table">
    <thead><tr><th>Time</th><th>M/C</th><th>Alert</th><th>Plan</th><th>Actual</th><th>By</th></tr></thead>
    <tbody>
<?php
// rows from ScanService::alertRow (no kind: a scan not the same as the plan), noScan, noStock, overMax or overKg
foreach ($rows as $r):
    $bad = fn (string $text, bool $on, string $tone = 'is-bad') => $on ? '<span class="' . $tone . '">' . e($text) . '</span>' : e($text);
    [$alert, $tone, $plan, $actual] = match ($r['kind'] ?? '') {
        'noscan' => ['No material scanned', 'material', e($r['plan_code']), e(number_format($r['produced']) . ' pcs') . '<br>' . $bad('No scan', true, 'is-over')],
        'stock'  => ['Not enough stock', 'material', e($r['material'] . ' · ' . $r['form']) . '<br>' . e('In system ' . $r['before'] . ' kg'), $bad('Taken ' . $r['kg'] . ' kg · left ' . $r['after'] . ' kg', true, 'is-over')],
        'over'   => ['Over produced', 'material', e($r['plan_code']) . '<br>' . e('Max ' . number_format($r['max']) . ' pcs'), $bad(number_format($r['produced']) . ' pcs', true, 'is-over')],
        'kg'     => ['Over Kg', 'part', e($r['plan_code']) . '<br>' . e('Max ' . $r['max'] . ' kg'), $bad($r['kg'] . ' kg', true)],
        default  => ['Different from plan' . (($r['part_label'] ?? '') === 'Mold' ? ' · Mold' : ''), 'part',
            e($r['plan_code'] ?? '—') . '<br>' . e($r['plan_material'] ?? '—'),
            $bad($r['part_code'] ?? '—', $r['part_bad']) . '<br>' . $bad($r['material'], $r['material_bad'])],
    };
?>
      <tr>
        <td data-label="Time"><span><?= e(date('M j, H:i', strtotime((string) $r['scanned_at']))) ?> <span class="text-muted"><?= $r['shift'] === 'night' ? 'Night' : 'Day' ?></span></span></td>
        <td data-label="M/C"><span><strong><?= e($r['machine']) ?></strong> <span class="text-muted"><?= e($r['line']) ?></span></span></td>
        <td data-label="Alert"><span><span class="history-result" data-tone="<?= $tone ?>"><?= e($alert) ?></span></span></td>
        <td data-label="Plan"><span><?= $plan ?></span></td>
        <td data-label="Actual"><span><?= $actual ?></span></td>
        <td data-label="By"><?= $who($r['by'] ?? null) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</div>
<?php endif; ?>
<?php if ($tab === 'data') { require __DIR__ . '/../partials/settings-data.php'; } ?>
<?php if (!$railMode): ?>
</div><?php // .settings-pane ?>
</div><?php // .settings-layout ?>
<?php endif; ?>
</div><?php // .teams-main ?>
</div><?php // .teams-page ?>

<script>
  // A switch, a role or a filter saves or shows at once (plain form posts and gets, no other script).
  for (const form of document.querySelectorAll('form[data-autosubmit]')) form.addEventListener('change', () => form.submit());
  // Users -> Show: only the rows of the picked role; kept for the tab (sessionStorage) since a row change reloads the page
  // Search: a name, with the role picked (the user 2026-12-11); both kept for the tab since a row change reloads the page
  const roleFilter = document.querySelector('#user_role_filter');
  const userSearch = document.querySelector('#user_search');
  const showRole = () => {
    const words = userSearch.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
    for (const row of document.querySelectorAll('.user-list .user-row[data-role]')) {
      const name = row.querySelector('.user-name').textContent.toLowerCase();
      row.hidden = (roleFilter.value !== '' && row.dataset.role !== roleFilter.value) || !words.every((w) => name.includes(w));
    }
    sessionStorage.setItem('plan_board_user_role', roleFilter.value);
    sessionStorage.setItem('plan_board_user_search', userSearch.value);
  };
  if (roleFilter) {
    roleFilter.value = sessionStorage.getItem('plan_board_user_role') ?? '';
    if (roleFilter.selectedIndex < 0) roleFilter.value = ''; // a role with no users any more
    userSearch.value = sessionStorage.getItem('plan_board_user_search') ?? '';
    roleFilter.addEventListener('change', showRole);
    userSearch.addEventListener('input', showRole);
    showRole();
  }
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
