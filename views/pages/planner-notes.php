<div class="teams-page notes-layout"><?php // the Teams rail on Notes too, so the Plan pages feel the same (the user 2026-11-28: "parang may kulang") ?>
<?php $railActive = 'notes'; require __DIR__ . '/../partials/plan-rail.php'; ?>
<div class="teams-main">
<div class="page-header">
  <div>
    <h1 class="page-title">Notes</h1>
    <?php $now = Shift::current(); $other = $shift !== $now; $badge = PlannerController::badge($shift); ?>
    <p class="page-date text-sm text-muted"><?= e($shift['title']) ?><?php if ($other): ?> <span class="badge badge-warning"><?= e($badge) ?></span><?php endif; ?></p>
  </div>
</div>

<section id="notes_page" data-url="<?= e(url('planner/data')) ?>"
         data-save-url="<?= e(url('planner/note')) ?>" data-remove-url="<?= e(url('planner/note/remove')) ?>"
         data-token="<?= e(Auth::csrfToken()) ?>" data-me="<?= e((string) (Auth::user()['full_name'] ?? '')) ?>">
  <p class="text-sm text-muted" id="notes_message" role="status">Loading…</p>
  <div class="note-board" id="notes_board"></div>
</section>

</div>
<div class="notes-split" id="notes_split" role="separator" aria-orientation="vertical" aria-label="Resize the Excel preview (arrow keys)" tabindex="0"></div><?php // drag to widen or narrow the preview (the user 2026-11-28); planner-notes.js ?>
<aside class="teams-side notes-sheet" id="note_side" aria-label="Excel preview" data-sheet-url="<?= e(url('planner/sheet')) ?>"><?php // the Sheet preview beside the notes, fetched again after each save (the user 2026-11-28); planner-notes.js loadSheet ?>
  <div class="notes-sheet-head"><h2 class="text-sm modal-label">Excel preview</h2>
    <div class="preview-zoom" role="group" aria-label="Zoom"><button type="button" data-zoom="-1" aria-label="Zoom out">−</button><span class="text-xs text-muted" id="zoom_value" aria-live="polite"></span><button type="button" data-zoom="1" aria-label="Zoom in">+</button></div>
  </div>
  <div class="sheet-view" tabindex="0" aria-label="Excel preview, scroll or drag to see all of it"><div class="sheet-scale" id="sheet_scale"><p class="text-xs text-muted">Loading…</p></div></div>
</aside>
</div>
