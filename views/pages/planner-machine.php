<?php
// The Plan page (one page since 2026-11-28, option A, the user): the Teams rail | the lines (Line 1..7, the active-row
// look of a Teams list) | the open line's machines as tiles | the picked machine: its runs and "Add a run".
// Requires: $shift. Optional: $code (a machine to open, from /planner?code= or the old /planner/machine?code=).
$now = Shift::current(); $other = $shift !== $now; $badge = PlannerController::badge($shift);
?>
<div class="rail-page"><?php // the rail at the very top, where it is on the Dashboard, so it does not move between pages (the user 2026-12-10) ?>
<?php $railActive = 'plan'; require __DIR__ . '/../partials/plan-rail.php'; ?>
<div class="rail-page-main">
<?php if (AppSettings::on('plan_calendar')): ?>
<div class="plan-top"><?php // calendar header (option B, the user 2026-12-17): Day / Night left, the day with arrows in the middle, the date picker right ?>
  <div class="plan-top-title">
    <h1 class="sr-only">Plan</h1>
    <?php $near = fn (int $days) => url('planner?' . http_build_query(['date' => date('Y-m-d', strtotime($shift['date'] . ($days > 0 ? ' +1 day' : ' -1 day'))), 'shift' => $shift['key']])); ?>
    <form class="shift-pick plan-shift plan-cal" method="get" action="<?= e(url('planner')) ?>" data-autosubmit><?php // a date and Day or Night (an ended shift: read only); the session keeps it (the user, 2026-11-19) ?>
      <div class="plan-cal-start"><span class="apple-seg" role="radiogroup" aria-label="Shift"><?php // Apple style like the Sheet preview (the user 2026-12-17) ?><?php foreach (['day' => 'Day', 'night' => 'Night'] as $key => $name): ?><label><input type="radio" name="shift" value="<?= $key ?>"<?= $shift['key'] === $key ? ' checked' : '' ?>><span><?= $name ?></span></label><?php endforeach; ?></span><button type="button" class="plan-peek" data-drawer-open aria-controls="plan_drawer" aria-expanded="false" title="Show the Excel preview beside the plan"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>Preview</button></div>
      <div class="plan-cal-mid">
        <div class="plan-cal-day">
          <a class="plan-cal-arrow" href="<?= e($near(-1)) ?>" aria-label="Previous day">‹</a>
          <p class="page-date"><?= e(date('l, M j', strtotime($shift['date']))) ?></p>
<?php if ($shift['date'] < Shift::lastPlanDate()): ?>
          <a class="plan-cal-arrow" href="<?= e($near(1)) ?>" aria-label="Next day">›</a>
<?php else: ?>
          <span class="plan-cal-arrow is-off" aria-hidden="true">›</span>
<?php endif; ?>
        </div>
<?php if ($other): ?>
        <span class="preview-badge"><?= e($badge) ?></span>
<?php else: ?>
        <span class="live live-pill text-xs">Today · editable</span>
<?php endif; ?>
      </div>
      <input class="input" type="date" name="date" value="<?= e($shift['date']) ?>" max="<?= e(Shift::lastPlanDate()) ?>" aria-label="Pick a date" required>
      <noscript><button class="btn btn-outline btn-sm" type="submit">Show</button></noscript>
    </form>
<?php else: ?>
<div class="plan-top"><?php // the old header, kept for Settings -> General "Calendar header" off (the user 2026-12-17) ?>
  <div class="plan-top-title">
    <h1 class="page-title">Plan</h1>
    <div class="board-day">
      <p class="page-date text-sm text-muted"><?= e($shift['title']) ?></p>
<?php if ($other): ?>
      <span class="preview-badge"><?= e($badge) ?></span>
<?php else: ?>
      <span class="live live-pill text-xs">Today · editable</span>
<?php endif; ?>
      <form class="shift-pick plan-shift" method="get" action="<?= e(url('planner')) ?>" data-autosubmit>
        <input class="input" type="date" name="date" value="<?= e($shift['date']) ?>" max="<?= e(Shift::lastPlanDate()) ?>" aria-label="Date" required>
        <span class="apple-seg" role="radiogroup" aria-label="Shift"><?php // Apple style like the Sheet preview (the user 2026-12-17) ?><?php foreach (['day' => 'Day', 'night' => 'Night'] as $key => $name): ?><label><input type="radio" name="shift" value="<?= $key ?>"<?= $shift['key'] === $key ? ' checked' : '' ?>><span><?= $name ?></span></label><?php endforeach; ?></span>
        <noscript><button class="btn btn-outline btn-sm" type="submit">Show</button></noscript>
      </form>
    </div>
<?php endif; ?>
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
      <div class="arc-menu" id="copy_menu" hidden><?php // check lists: where to (All lines first), then from which shift (the user 2026-12-17) ?>
        <p class="copy-group">Copy to</p>
        <div class="copy-list">
          <label><span>All lines</span><input type="radio" name="scope" value="all" checked></label>
          <label><span id="copy_line_head">This line only</span><input type="radio" name="scope" value="line"></label>
        </div>
        <p class="copy-group">Copy from</p>
        <div class="copy-list">
<?php $first = true; foreach (PlannerController::copySources($shift) as $key => $from): ?>
          <label><span><?= e($from['label']) ?> · <?= e(date('M j', strtotime($from['date']))) ?></span><input type="radio" name="from" value="<?= e($key) ?>"<?= $first ? ' checked' : '' ?>></label>
<?php $first = false; endforeach; ?>
<?php $pickDate = AppSettings::on('plan_copy_date'); if ($pickDate): ?>
          <label><span>Pick a date</span><input type="radio" name="from" value="pick"></label>
<?php endif; ?>
        </div>
<?php if ($pickDate): $before = Shift::previous($shift); $from = PlannerService::lastPlanned($shift) ?? $before; // Settings -> General "Copy from any date" (the user 2026-12-14), starts on the newest planned shift ?>
        <div class="copy-pick">
          <span class="pick-seg"><input class="input" type="date" name="from_date" value="<?= e($from['date']) ?>" max="<?= e($before['date']) ?>" aria-label="Copy from date"><select class="input" name="from_shift" aria-label="Copy from shift"><option value="day"<?= $from['key'] === 'day' ? ' selected' : '' ?>>Day shift</option><option value="night"<?= $from['key'] === 'night' ? ' selected' : '' ?>>Night shift</option></select></span>
        </div>
<?php endif; ?>
        <button class="btn btn-sm copy-go" type="submit" id="copy_go">Copy all lines</button>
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
<?php require __DIR__ . '/../partials/plan-preview-drawer.php'; ?>
</div>
</div>
