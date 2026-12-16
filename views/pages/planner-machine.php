<?php
// The Plan page (one page since 2026-11-28, option A, the user): the Teams rail | the lines (Line 1..7, the active-row
// look of a Teams list) | the open line's machines as tiles | the picked machine: its runs and "Add a run".
// Requires: $shift. Optional: $code (a machine to open, from /planner?code= or the old /planner/machine?code=).
$now = Shift::current(); $other = $shift !== $now; $badge = PlannerController::badge($shift);
?>
<div class="rail-page"><?php // the rail at the very top, where it is on the Dashboard, so it does not move between pages (the user 2026-12-10) ?>
<?php $railActive = 'plan'; require __DIR__ . '/../partials/plan-rail.php'; ?>
<div class="rail-page-main">
<div class="plan-top"><?php // option A (the user 2026-11-28): Plan + the last edit under it on the left; the shift pill and the date + shift picker beside it (2026-12-10) ?>
  <div class="plan-top-title">
    <h1 class="page-title">Plan</h1>
    <div class="board-day"><?php // the same top as the Dashboard: the date and shift, the pill beside it (the user, 2026-12-09, option B) ?>
      <p class="page-date text-sm text-muted"><?= e($shift['title']) ?></p>
<?php if ($other): ?>
      <span class="badge badge-warning"><?= e($badge) ?></span>
<?php else: ?>
      <span class="live live-pill text-xs">Today · editable</span>
<?php endif; ?>
      <?php // the date and shift right beside the pill (the user 2026-12-10: "ilapit mo dito") ?>
      <form class="shift-pick plan-shift" method="get" action="<?= e(url('planner')) ?>" data-autosubmit><?php // a date and Day or Night (an ended shift: read only); the session keeps it (the user, 2026-11-19) ?>
        <span class="pick-seg"><input class="input" type="date" name="date" value="<?= e($shift['date']) ?>" max="<?= e(Shift::lastPlanDate()) ?>" aria-label="Date" required><select class="input" name="shift" aria-label="Shift"><option value="day"<?= $shift['key'] === 'day' ? ' selected' : '' ?>>Day shift</option><option value="night"<?= $shift['key'] === 'night' ? ' selected' : '' ?>>Night shift</option></select></span>
        <noscript><button class="btn btn-outline btn-sm" type="submit">Show</button></noscript>
      </form>
    </div>
    <p class="plan-activity text-xs text-muted" id="plan_activity" hidden></p>
  </div>
</div>
<?php if (!empty($flash)): [$alertType, $alertMessage] = $flash; ?>
<div class="plan-flash"><?php require __DIR__ . '/../components/alert.php'; ?></div>
<?php endif; ?>
<?php if (($test = TestData::bannerText($shift)) !== null): // Settings -> Lab test data (2026-11-23) ?>
<p class="test-banner" role="status"><b><?= e($test) ?></b><span>Clear it in Settings → Lab.</span></p>
<?php endif; ?>

<dialog class="ios-alert" id="cancel_dialog" aria-labelledby="cancel_title"><?php // Cancel Line N: an iPhone-style alert (the user, 2026-12-09) ?>
  <div class="ios-alert-body"><h2 id="cancel_title"></h2><p id="cancel_text"></p></div>
  <div class="ios-alert-actions"><button type="button" id="cancel_no">Keep</button><button type="button" id="cancel_yes" class="is-danger">Remove</button></div>
</dialog>
<section id="machine"
         data-code="<?= e($code ?? '') ?>"
         data-token="<?= e(Auth::csrfToken()) ?>"
         data-plan-url="<?= e(url('planner')) ?>"
         data-url="<?= e(url('planner/data')) ?>"
         data-parts-url="<?= e(url('planner/parts')) ?>"
         data-masterlist-url="<?= e(url('planner/masterlist')) ?>"
         data-item-url="<?= e(url('planner/item')) ?>"
         data-update-url="<?= e(url('planner/item/update')) ?>"
         data-remove-url="<?= e(url('planner/item/remove')) ?>"
         data-order-url="<?= e(url('planner/item/order')) ?>"
         data-save-line-url="<?= e(url('planner/save-line')) ?>"
         data-shown="<?= e($shift['date'] . ' ' . $shift['key']) ?>"
         data-presence-url="<?= e(url('planner/presence')) ?>"
         class="teams">
  <aside class="teams-list" aria-label="Lines">
    <p class="teams-list-head"><span>Lines</span><span class="text-xs text-muted"><?= e($shift['label'] ?? $shift['title']) ?></span></p>
    <ul id="line_list"></ul>
  </aside>
  <div class="teams-mid"><?php // the line's tiles, and under them the picked machine's runs (the user 2026-11-28: "nasa baba ng Line") ?>
  <div class="teams-main">
    <div class="teams-main-head"><?php // Copy Line N sits in the line's own head (the user, 2026-12-09) ?>
      <p><b id="line_title">Line</b> <span class="text-sm text-muted" id="line_sum"></span></p>
<?php if (!PlannerController::readOnly($shift)): // Copy all: a menu of the 2 shifts before, a pick copies (option A, the user 2026-12-08) ?>
    <div class="line-actions">
    <button class="btn btn-outline btn-sm line-remove" type="button" id="line_remove" hidden></button><?php // Remove Line N: the copied runs of the open line not saved yet (the user, 2026-12-16) ?>
    <form class="copy-menu" method="post" action="<?= e(url('planner/copy')) ?>" data-once>
      <?= csrf_field() ?><input type="hidden" name="shown" value="<?= e($shift['date'] . ' ' . $shift['key']) ?>"><input type="hidden" name="line" value="">
      <button class="btn btn-outline btn-sm" type="button" id="copy_btn" aria-haspopup="true" aria-expanded="false" aria-controls="copy_menu">Copy <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
      <div class="arc-menu" id="copy_menu" hidden><?php // the open line, or every line (Copy all back, the user 2026-12-10) ?>
<?php foreach (['line' => 'This line', 'all' => 'All lines'] as $scope => $head): ?>
        <p class="copy-group"<?= $scope === 'line' ? ' id="copy_line_head"' : '' ?>><?= $head ?></p>
<?php foreach (PlannerController::copySources($shift) as $key => $from): ?>
        <button class="arc-menu-link" type="submit" name="from" value="<?= e($key) ?>" data-scope="<?= $scope ?>">From <?= e($from['label']) ?> · <?= e(date('M j', strtotime($from['date']))) ?></button>
<?php endforeach; ?>
<?php endforeach; ?>
<?php if (AppSettings::on('plan_copy_date')): $before = Shift::previous($shift); $from = PlannerService::lastPlanned($shift) ?? $before; // Settings -> General "Copy from any date" (the user 2026-12-14), starts on the newest planned shift ?>
        <p class="copy-group">Pick a date</p>
        <div class="copy-pick">
          <span class="pick-seg"><input class="input" type="date" name="from_date" value="<?= e($from['date']) ?>" max="<?= e($before['date']) ?>" aria-label="Copy from date"><select class="input" name="from_shift" aria-label="Copy from shift"><option value="day"<?= $from['key'] === 'day' ? ' selected' : '' ?>>Day shift</option><option value="night"<?= $from['key'] === 'night' ? ' selected' : '' ?>>Night shift</option></select></span>
          <span class="copy-pick-actions"><button class="btn btn-outline btn-sm" type="submit" name="from" value="pick" data-scope="line">This line</button><button class="btn btn-outline btn-sm" type="submit" name="from" value="pick" data-scope="all">All lines</button></span>
        </div>
<?php endif; ?>
      </div>
    </form>
    </div>
<?php endif; ?>
    </div>
    <p class="text-sm text-muted" id="machine_message" role="status">Loading…</p>
    <div class="draft-bar" id="draft_bar" role="status" hidden><?php // copied runs not on the Board yet (option B, 2026-12-07) ?>
      <span id="draft_text"></span>
      <button class="btn btn-sm" type="button" id="draft_save_line"></button>
    </div>
    <div class="plan-tiles" id="machine_tiles"></div>
  </div>
  <section class="teams-side teams-runs" aria-labelledby="machine_title">
    <h2 class="machine-title" id="machine_title">Pick a machine</h2>
    <p class="text-sm text-muted" id="machine_hint">Click a machine above to see its runs; add one on the right.</p>
    <div id="machine_items" class="modal-items"></div>
  </section>
  </div>

  <div class="teams-right"><?php // Add a run, its own panel (the user 2026-11-28: "dapat hiwalay") ?>
  <aside class="teams-side teams-add" id="add_panel" inert><?php // always there; says what to do before a machine is picked (the user 2026-11-28: "bakit nawawala") ?>
    <button class="add-close" type="button" id="add_close" aria-label="Close">×</button><?php // Add a run is a drawer from the right (the user 2026-12-15): a machine tile opens it, × / Done / Esc close it ?>
    <p class="text-sm text-muted" id="add_hint">Add a run: pick a machine first.</p>
  <form id="machine_form" class="modal-form" autocomplete="off" hidden>
    <h2 class="text-sm modal-label" id="form_title">Add a run</h2>
    <label class="text-sm" for="part_q">Part (code or name)</label>
    <input class="input" id="part_q" type="search" placeholder="Type or pick a part: 1580906-00 or LENS STOP">
    <p class="text-xs text-muted">No part running? Leave this empty and pick only a status, for example NO PRODUCTION.</p>
    <div id="part_results" class="part-results" hidden></div>
    <dl class="part-chosen" id="part_chosen" hidden></dl>
    <div class="modal-row2">
      <div>
        <label class="text-sm" for="mold">Mold #</label>
        <div class="mold-pick"><?php // type it, or pick one of the part's Masterlist molds (design A, the user 2026-12-14); 0 = no mold ?>
          <input class="input" id="mold" maxlength="4" placeholder="3" inputmode="numeric">
          <button class="mold-btn" type="button" id="mold_btn" aria-label="Show molds" aria-expanded="false" aria-controls="mold_list" hidden><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
          <div class="mold-list" id="mold_list" hidden></div>
        </div>
      </div>
      <div>
        <label class="text-sm" for="target">Target</label>
        <input class="input" id="target" maxlength="100" placeholder="23 000 / CONT" autocapitalize="characters">
      </div>
      <div>
        <label class="text-sm" for="kls">Mats (kls)</label>
        <input class="input" id="kls" maxlength="50" placeholder="50 KGS">
      </div>
    </div>
    <p class="text-xs text-muted" id="mold_note" hidden></p>
    <p class="mats-calc text-xs text-muted" id="kls_calc" hidden></p><?php // the Mats formula, worked out (planner-machine.js autoMats) ?>
    <div class="status-row"><?php // the priority sits beside the status (the user, 2026-11-20) ?>
      <div>
        <label class="text-sm" for="status">Status of this run</label>
        <select class="input status-select" id="status"></select>
      </div>
      <div>
        <label class="text-sm" for="priority">Priority</label>
        <select class="input" id="priority"><option value="">None</option><?php for ($p = 1; $p <= 20; $p++): ?><option value="<?= $p ?>"><?= $p ?></option><?php endfor; ?></select>
      </div>
      <div class="crit-cell mark-group" role="group" aria-label="Marks"><button class="btn btn-outline crit-btn" type="button" id="critical" aria-pressed="false">Critical</button><button class="btn btn-outline crit-btn circle-btn" type="button" id="circled" aria-pressed="false">Circle</button></div><?php // Marks (option B, the user 2026-12-03): ★ Critical (any status, 2026-11-25) + Circle (the red ring on the sheet); drawn by criticalButton / circleButton ?>
    </div>
    <p class="text-sm plan-error" id="plan_error" role="alert" hidden></p>
    <div class="machine-actions">
      <button class="btn" type="submit">Save</button>
      <button class="btn btn-outline" type="button" id="add_done">Done</button>
    </div>
  </form>
  </aside>
  </div>
</section>
</div>
</div>
