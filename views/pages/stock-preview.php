<?php
// Stock -> Preview (the user, 2026-12-08): the Plan's Sheet preview (PlanExcel::html, the same viewer) for the Stock people,
// view and download only, no Sign-off. Requires: $shift, $sheet (StockController::preview; null while the plan is not verified).
$query = http_build_query(['date' => $shift['date'], 'key' => $shift['key']]);
$badge = PlannerController::badge($shift);
?>
<div class="teams-page">
<?php $railActive = 'preview'; require __DIR__ . '/../partials/stock-rail.php'; ?>
<div class="teams-main preview-panel">
<div class="page-header preview-head">
  <div>
    <h1 class="page-title">Sheet preview</h1>
    <p class="page-date text-sm text-muted"><?= e($shift['title']) ?><?= $sheet === null ? '' : ' · what the Excel will look like' ?><?php if ($badge): ?> <span class="badge badge-warning"><?= e($badge) ?></span><?php endif; ?></p>
  </div>
  <div class="preview-tools">
    <form class="shift-pick" method="get" action="<?= e(url('stock/preview')) ?>" id="preview_shift">
      <span class="pick-seg"><input class="input" type="date" name="date" value="<?= e($shift['date']) ?>" max="<?= e(Shift::lastPlanDate()) ?>" aria-label="Date" required><select class="input" name="key" aria-label="Shift"><option value="day"<?= $shift['key'] === 'day' ? ' selected' : '' ?>>Day shift</option><option value="night"<?= $shift['key'] === 'night' ? ' selected' : '' ?>>Night shift</option></select></span>
      <noscript><button class="btn btn-outline btn-sm" type="submit">Show</button></noscript>
    </form>
<?php if ($sheet !== null): ?>
    <div class="preview-zoom" role="group" aria-label="Zoom">
      <span class="text-xs text-muted" id="zoom_value" aria-live="polite"></span>
    </div>
    <a class="btn btn-outline btn-sm" href="<?= e(url('stock/preview/excel') . '?' . $query) ?>" aria-label="Download .xlsx"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>.xlsx</a>
<?php endif; ?>
  </div>
</div>

<?php if ($sheet === null): ?>
<?php [$alertType, $alertMessage] = ['warning', 'This plan is not verified yet. It shows here after a Planner admin verifies it.']; require __DIR__ . '/../components/alert.php'; ?>
<?php else: ?>
<div class="sheet-view" id="sheet_view" tabindex="0" aria-label="Sheet preview, scroll to see all of it">
  <div class="sheet-scale" id="sheet_scale"><?= $sheet // built by PlanExcel::html, every text escaped there ?></div>
</div>
<?php endif; ?>
</div>
</div>
