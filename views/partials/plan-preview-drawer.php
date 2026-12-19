<?php
// The Sheet preview as a drawer from the right on the Plan page (option A, the user 2026-12-19: the planners want to see the
// Preview while they plan). View only: it fetches GET /planner/sheet (the same sheet as the Notes page) and never touches the
// plan, so a run being typed or a copied draft is not lost. Requires: $shift.
?>
<aside class="plan-drawer" id="plan_drawer" aria-label="Sheet preview" data-sheet-url="<?= e(url('planner/sheet')) ?>" inert>
  <div class="plan-drawer-head">
    <div class="plan-drawer-pick"><input class="input" type="date" id="drawer_date" value="<?= e($shift['date']) ?>" max="<?= e(Shift::lastPlanDate()) ?>" aria-label="Preview date"><span class="apple-seg" role="radiogroup" aria-label="Preview shift"><?php foreach (['day' => 'Day', 'night' => 'Night'] as $key => $name): ?><label><input type="radio" name="drawer_shift" value="<?= $key ?>"<?= $shift['key'] === $key ? ' checked' : '' ?>><span><?= $name ?></span></label><?php endforeach; ?></span></div>
    <div class="preview-zoom" role="group" aria-label="Zoom">
      <button type="button" data-zoom="-1" aria-label="Zoom out">−</button>
      <span class="text-xs text-muted" id="drawer_zoom" aria-live="polite"></span>
      <button type="button" data-zoom="1" aria-label="Zoom in">+</button>
    </div>
    <button type="button" class="plan-drawer-x" data-drawer-close aria-label="Close preview">×</button>
  </div>
  <div class="sheet-view" tabindex="0" aria-label="Sheet preview, scroll or drag to see all of it"><div class="sheet-scale" id="drawer_scale"><p class="text-xs text-muted">Loading…</p></div></div>
</aside>
<script type="module" src="<?= e(asset('js/plan-drawer.js')) ?>"></script>
