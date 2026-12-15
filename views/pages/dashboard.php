<?php // The rail of the user's area on the Dashboard too, Board active (the user 2026-12-10: nothing else changes): Plan rail for planners and
// admins of the Plan, Stock rail for MH and admins of Stock, none for other roles and on the public /board.
$rail = null;
if (empty($allLines)) {
    $role = Auth::user()['role'] ?? '';
    $rail = $role === 'planner' || ($role === 'admin' && Auth::inArea('planner')) ? 'plan' : ($role === 'mh' || $role === 'scanner' || $role === 'viewer' || $role === 'admin' ? 'stock' : null); // an admin with no side yet: the Stock rail with Board only (the user 2026-12-10)
}
if ($rail !== null): ?>
<div class="rail-page">
<?php $railActive = 'board'; require __DIR__ . '/../partials/' . $rail . '-rail.php'; ?>
<div class="rail-page-main">
<?php endif; ?>
<?php if (empty($allLines) && (Auth::user()['role'] ?? '') === 'admin' && Auth::sideOf((int) Auth::user()['id'], (string) Auth::user()['employee_id']) === ''): // an admin with no "Admin of" yet sees only this page: say why (the user 2026-12-10) ?>
<?php [$alertType, $alertMessage] = ['warning', 'You have no "Admin of" yet, so you see only the Dashboard. Ask the super admin to set it in Settings → Users (Planner, MH or Admin).']; require __DIR__ . '/../components/alert.php'; ?>
<?php endif; ?>
<?php // Header (the user, 2026-11-23): the look of option C (legend chips, date + shift in one box) with the LINE of option A: row 1 =
// title + shift title, Live at the right; a line; row 2 = legend chips, then the date + shift box and Alert history at the right. ?>
<div class="board-header">
  <div class="board-head-row">
    <div>
<?php if (!empty($diffPage)): // the machines different from the plan (option C, the user 2026-12-08); dashboard.js draws only those ?>
      <h1 class="page-title">Different from plan</h1>
<?php elseif (!empty($allLines)): // /board: no visible title, so the board starts higher (the user, 2026-11-18); the header says "Machine board" ?>
      <h1 class="sr-only">Machine board</h1>
<?php else: ?>
      <h1 class="page-title">Dashboard</h1>
<?php endif; ?>
      <div class="board-day"><?php // Live beside "… · Day shift" (the user, 2026-12-09) ?>
        <p class="page-date text-sm text-muted" id="page_day"><?= e(Shift::current()['title']) ?></p>
        <span class="live live-pill text-xs" id="board_updated"></span>
      </div>
    </div>
    <div class="board-head-pills"><?php // every line's "different from plan" in one pill, left of Live (the user 2026-11-28) ?>
<?php if (empty($diffPage) && (!empty($allLines) || Auth::user()['role'] === 'admin')): // the red box opens the Different from plan page, on /board its public twin (2026-12-08) ?>
      <span class="diff-pill is-same text-xs" id="board_same" hidden></span>
      <a class="diff-pill text-xs" id="board_diff" href="<?= e(url(!empty($allLines) ? 'board/different' : 'dashboard/different')) ?>" title="See these machines" hidden></a>
<?php endif; ?>

    </div>
  </div>
<?php if (empty($diffPage)): // the Different from plan page has no legend, date box or Alert history (the user, 2026-12-08) ?>
  <div class="board-head-row board-head-tools">
    <div class="board-keys">
    <p class="board-key" role="group" aria-label="Legend"><?php // what the marks on the Running rows mean, once (the user, 2026-11-20) ?><?php // option C (the user, 2026-11-23): a "Legend" label, each mark in a small tinted circle, shorter words ?><span class="board-key-label">Legend</span><span><b class="run-mark is-ok">✓</b> Same as plan</span><span><b class="run-mark is-x">✗</b> Different from plan</span><span><b class="run-mark is-q">?</b> No plan</span><span><b class="run-mark is-wait"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 22h14M5 2h14M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"/></svg></b> Waiting</span></p>
    <?php // The badges after a scanned Material, from the sack QR letter (option B, its own row, the user 2026-11-24); same classes as sackType() in dashboard.js ?>
    <p class="board-key board-key-sack" role="group" aria-label="Material type"><span class="board-key-label">Material</span><span class="badge sack-type badge-info">Virgin</span><span class="badge sack-type badge-warning">Mixed</span><span class="badge sack-type badge-success">Recycled</span></p>
    </div>
    <div class="shift-pick" id="shift_pick"><?php // a date and a shift to look at a past plan, read only (the user's request, 2026-11-17), on the Dashboard and /board ?>
      <span class="pick-seg"><input class="input" type="date" id="pick_date" aria-label="Date" value="<?= e(Shift::current()['date']) ?>" max="<?= e(Shift::current()['date']) ?>"><select class="input" id="pick_key" aria-label="Shift"><option value="day"<?= Shift::current()['key'] === 'day' ? ' selected' : '' ?>>Day shift</option><option value="night"<?= Shift::current()['key'] === 'night' ? ' selected' : '' ?>>Night shift</option></select></span>
      <button class="btn btn-outline btn-sm history-btn" type="button" id="history_btn" aria-controls="history_panel" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg> Alert history <b class="history-count" hidden></b></button>
    </div>
  </div>
<?php endif; ?>
</div>

<aside class="history-panel" id="history_panel" aria-label="Alert history" hidden><?php // the shift's alerts, a side panel at the right (option A, the user 2026-11-23); filled by dashboard.js renderHistory ?>
  <div class="history-panel-head"><h2>Alert history</h2><button class="btn btn-outline btn-sm" type="button" id="history_close">Close</button><?php // a text button, not ✕ (the user, 2026-11-23) ?></div>
  <div class="history-filters" id="history_filters" hidden></div>
  <div class="history-panel-list" id="history_list"></div>
</aside>

<?php $test = TestData::bannerText(Shift::current()); // filled again by dashboard.js with every refresh (board data `test`) ?>
<p class="test-banner" id="test_banner" role="status"<?= $test === null ? ' hidden' : '' ?>><b id="test_banner_text"><?= e($test ?? '') ?></b><span>Clear it in Settings → Test data.</span></p>

<section class="board" id="board"<?= !empty($allLines) ? ' data-all' : '' ?><?= !empty($diffPage) ? ' data-diff' : '' ?><?= AppSettings::on('board_card_view') ? ' data-card-view' : '' ?> aria-label="Machines today" data-board-url="<?= e($boardUrl ?? url('dashboard/board')) ?>">
  <div id="board_lines"><?php $chips = !empty($allLines) ? 2 : 4; $tabs = empty($allLines); $shape = 'cards'; require __DIR__ . '/../components/skeleton.php'; ?></div>
</section>

<?php if (!empty($allLines)): // /board: the alerts of machines not the same as the plan, side by side over the board (dashboard.js renderAlerts) ?>
<div class="alert-stack" id="alert_stack" hidden></div>
<button class="btn btn-outline btn-sm sound-btn" type="button" id="sound_btn" data-sound="<?= e(AppSettings::alertSound()['url']) ?>" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M19 5a10 10 0 0 1 0 14"/></svg> Turn on alert sound</button><?php // a browser plays sound only after one click on the page ?>
<?php endif; ?>

<?php if (!empty($allLines) && empty($diffPage)): // the legend of the Excel (12 status colors): only on the public Machine board (/board), a footer under the cards (the user, 2026-11-18; it was at the top, then sticky) ?>
<ul class="status-legend is-footer" aria-label="Status colors">
<?php foreach (require __DIR__ . '/../../app/Config/machine_statuses.php' as $key => $s): ?>
  <li style="background:<?= e($s['color']) ?>"><?php if ($key === 'critical'): // the planner's red star, as on the cards ?><span class="mcard-star" aria-hidden="true">★ </span><?php endif; ?><?= e($s['name']) ?></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php if ($rail !== null): ?>
</div>
</div>
<?php endif; ?>
