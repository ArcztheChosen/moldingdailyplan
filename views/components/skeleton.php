<?php
// Loading skeleton: gray shapes like the page that is about to appear (line tabs, the totals chips, then cards or tiles),
// so nothing jumps when the data arrives. The page script replaces it when it draws the real content.
// Input: $chips (how many chips), $shape ('cards' for the Dashboard, 'tiles' for the Plan page), $tabs (false on /board: no line tabs).
?>
<div class="sk-wrap" role="status" aria-label="Loading">
<?php if ($tabs ?? true): ?>
  <div class="sk-tabs" aria-hidden="true">
<?php for ($i = 0; $i < 4; $i++): ?>
    <i class="sk sk-tab"></i>
<?php endfor; ?>
  </div>
<?php endif; ?>
  <div class="sk-chips" aria-hidden="true">
<?php for ($i = 0; $i < $chips; $i++): ?>
    <i class="sk sk-chip"></i>
<?php endfor; ?>
  </div>
<?php if ($shape === 'cards'): ?>
  <div class="mcards" aria-hidden="true">
    <i class="sk sk-card sk-card-tall"></i>
<?php for ($i = 0; $i < 11; $i++): ?>
    <i class="sk sk-card"></i>
<?php endfor; ?>
  </div>
<?php else: ?>
  <div class="board-grid" aria-hidden="true">
<?php for ($i = 0; $i < 12; $i++): ?>
    <i class="sk sk-tile"></i>
<?php endfor; ?>
  </div>
<?php endif; ?>
</div>
