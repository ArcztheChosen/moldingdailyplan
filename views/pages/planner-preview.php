<?php // Sheet preview (option A, the user 2026-11-25): the picked shift's Excel, every line, as HTML from PlanExcel::html (the same layout as the download). ?>
<div class="teams-page"><?php // the Plan pages' rail here too: Preview is its item (the user 2026-11-28) ?>
<?php $railActive = 'preview'; require __DIR__ . '/../partials/plan-rail.php'; ?>
<div class="teams-main preview-panel">
<div class="page-header preview-head">
  <div>
    <h1 class="page-title">Sheet preview</h1>
    <?php $now = Shift::current(); $badge = PlannerController::badge($shift); ?>
    <p class="page-date text-sm text-muted"><?= e($shift['title']) ?> · what the Excel will look like<?php if ($badge): ?> <span class="badge badge-warning"><?= e($badge) ?></span><?php endif; ?></p>
  </div>
  <div class="preview-tools">
    <form class="shift-pick" method="get" action="<?= e(url('planner/preview')) ?>" id="preview_shift"><?php // any date up to today + Day / Night, like the Plan (the user, 2026-11-25); it is the Plan's remembered shift too ?>
      <span class="pick-seg"><input class="input" type="date" name="date" value="<?= e($shift['date']) ?>" max="<?= e(Shift::lastPlanDate()) ?>" aria-label="Date" required><select class="input" name="shift" aria-label="Shift"><option value="day"<?= $shift['key'] === 'day' ? ' selected' : '' ?>>Day shift</option><option value="night"<?= $shift['key'] === 'night' ? ' selected' : '' ?>>Night shift</option></select></span>
      <noscript><button class="btn btn-outline btn-sm" type="submit">Show</button></noscript>
    </form>
    <div class="preview-zoom" role="group" aria-label="Zoom">
      <span class="text-xs text-muted" id="zoom_value" aria-live="polite"></span>
    </div>
    <?php $cur = Shift::current(); $xlsx = ['title' => 'Download plan', 'note' => 'The plan sheet, like the Excel of the planner.', 'action' => url('planner/excel'), 'choices' => ['name' => 'pick', 'items' => [['now', 'Now', $cur['title'], false], ['range', 'Between dates', 'one sheet per shift', true]]], 'from' => date('Y-m-d', strtotime('-6 days')), 'to' => date('Y-m-d')]; require __DIR__ . '/../partials/xlsx-dialog.php'; ?><?php // like the Plan's Excel button: the icon says download (the user, 2026-11-25) ?>
  </div>
</div>

<div class="preview-body<?= $signoff === null ? ' no-signoff' : '' ?>"><?php // the sheet with the Sign-off card at its side (option C, the user 2026-11-25); stacked on a phone; no card while Settings switches it off ?>
<div class="sheet-view" id="sheet_view" tabindex="0" aria-label="Sheet preview, scroll to see all of it">
  <div class="sheet-scale" id="sheet_scale"><?= $sheet // built by PlanExcel::html, every text escaped there ?></div>
</div>

<?php if ($signoff !== null): ?>
<aside class="card signoff" aria-labelledby="signoff_title"><?php // Verified by / Received by in the system, no time shown (the user, 2026-11-25); PlanSignoff ?>
  <h2 class="signoff-title" id="signoff_title">Sign-off</h2>
<?php $msg = ['ok' => ['Signed.', 'success'], 'no_plans' => ['No plan between those dates: nothing to download.', 'warning'], 'denied' => ['You cannot sign this. Settings → Users chooses who signs.', 'error'], 'not_verified' => ['The plan is verified first, then received.', 'warning'], 'not_ready' => ['Sign-off cannot be saved: the settings table is missing.', 'warning'], 'stale' => ['The shift changed in another tab. Check the sheet, then sign again.', 'warning'], 'csrf' => ['The page expired. Sign again.', 'warning'], 'off' => ['Sign-off is switched off in Settings.', 'warning'], 'sent' => ['Sent. The admins who can verify get a pop-up.', 'success'], 'unverified' => ['Your verify was cancelled.', 'success'], 'not_signed' => ['You have not verified this plan.', 'warning'], 'cancelled' => ['Send cancelled.', 'success'], 'verified' => ['The plan is already verified.', 'warning'], 'full' => ['Two admins already verified this plan.', 'warning']][$_GET['signed'] ?? ''] ?? null; ?>
<?php if ($msg): ?>
  <p class="alert text-sm" data-type="<?= $msg[1] ?>" role="status"><?= e($msg[0]) ?></p>
<?php endif; ?>
<?php if (!$signoff['ready']): ?>
  <p class="text-sm text-muted">Cannot be used: the settings table (migration 014) is missing.</p>
<?php else: ?>
<?php if (!($signoff['verified']['valid'] ?? false)): // Send for verify: the planner asks the admins (the user, 2026-11-26); not shown once verified ?>
  <div class="signoff-send">
<?php if ($signoff['requested']['valid'] ?? false): ?>
    <p class="text-sm"><span class="badge badge-warning">Sent · waiting</span> <span class="text-muted">by <?= e($signoff['requested']['by']) ?></span></p>
    <form method="post" action="<?= e(url('planner/signoff')) ?>">
      <?= csrf_field() ?><input type="hidden" name="kind" value="cancel"><input type="hidden" name="shift" value="<?= e($shift['date'] . ' ' . $shift['key']) ?>">
      <button class="btn btn-sm btn-outline" type="submit">Cancel send</button>
    </form>
<?php elseif (!$signoff['can_verify']): ?>
<?php if ($signoff['requested']): ?>
    <p class="signoff-changed text-xs"><span aria-hidden="true">⚠</span> The plan changed after it was sent. Send again.</p>
<?php endif; ?>
    <form method="post" action="<?= e(url('planner/signoff')) ?>">
      <?= csrf_field() ?><input type="hidden" name="kind" value="request"><input type="hidden" name="shift" value="<?= e($shift['date'] . ' ' . $shift['key']) ?>">
      <button class="btn btn-sm signoff-btn" type="submit">Send for verify</button>
    </form>
    <p class="text-xs text-muted">Tells the admins who can verify.</p>
<?php endif; ?>
  </div>
<?php endif; ?>
<?php foreach (['verified' => ['Verified by', 'Verify plan', 'can_verify'], 'received' => ['Received by', 'Receive', 'can_receive']] as $kind => [$label, $button, $can]): $s = $signoff[$kind]; ?>
  <div class="signoff-row">
    <p class="signoff-label text-xs text-muted"><?= $label ?></p>
<?php if ($s && $s['valid']): ?>
    <p class="signoff-name is-ok"><span aria-hidden="true">✓</span> <?= e($s['by']) ?></p>
<?php elseif ($s): // signed, but the plan changed after it (or, for Received, it is not verified any more) ?>
    <p class="signoff-name is-old"><s><?= e($s['by']) ?></s></p>
<?php else: ?>
    <p class="signoff-name text-muted"><?= $kind === 'verified' ? 'Not verified' : 'Waiting' ?></p>
<?php endif; ?>
<?php if ($kind === 'verified' && $signoff['changed']): ?>
    <p class="signoff-changed text-xs"><span aria-hidden="true">⚠</span> Changed after verify: <?= e($signoff['changed']['line']) ?> · <?= e($signoff['changed']['machine']) ?> (<?= e($signoff['changed']['action']) ?>). Needs verify again.</p>
<?php endif; ?>
<?php // a second admin may verify too, names "A / B" (the user, 2026-12-01)
$second = $kind === 'verified' && ($s['valid'] ?? false) && count($s['ids']) < 2 && !in_array($signoff['me'], $s['ids'], true);
if ($signoff[$can] && (!($s['valid'] ?? false) || $second) && ($kind === 'verified' || ($signoff['verified']['valid'] ?? false))): ?>
    <form method="post" action="<?= e(url('planner/signoff')) ?>">
      <?= csrf_field() ?><input type="hidden" name="kind" value="<?= $kind ?>"><input type="hidden" name="shift" value="<?= e($shift['date'] . ' ' . $shift['key']) ?>">
      <button class="btn btn-sm signoff-btn" type="submit"><?= $button ?></button>
    </form>
<?php endif; ?>
<?php if ($kind === 'verified' && in_array($signoff['me'], $s['ids'] ?? [], true)): // take back my own verify; a second verifier stays (the user, 2026-12-09) ?>
    <form method="post" action="<?= e(url('planner/signoff')) ?>">
      <?= csrf_field() ?><input type="hidden" name="kind" value="unverify"><input type="hidden" name="shift" value="<?= e($shift['date'] . ' ' . $shift['key']) ?>">
      <button class="btn btn-sm btn-ghost" type="submit">Cancel my verify</button>
    </form>
<?php endif; ?>
  </div>
<?php endforeach; ?>
  <div class="signoff-who"><?php // only the admins who can verify (the user, 2026-11-25; others hidden 2026-12-04) ?>
    <p class="text-xs text-muted">Who can verify</p>
<?php if (!$signoff['admins']): ?>
    <p class="text-sm text-muted">No admin can verify yet.</p>
<?php endif; ?>
<?php foreach ($signoff['admins'] as $a): ?>
    <p class="signoff-admin text-sm"><span><?= e($a['name']) ?></span><span class="signoff-can"><span class="badge badge-success">Verify</span></span></p>
<?php endforeach; ?>
    <p class="text-xs text-muted">Only the admins whose Admin of is Planner (Settings → Users). Every planner can receive.</p>
  </div>
  <p class="text-xs text-muted">Up to two admins can verify (names "A / B"). The names go in the Excel. A change to the plan after the verify clears both.</p>
<?php endif; ?>
</aside>
<?php endif; ?>
</div>
</div>
</div>
