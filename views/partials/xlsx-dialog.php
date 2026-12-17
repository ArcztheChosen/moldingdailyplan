<?php
// The .xlsx button and its modal (option B, the user 2026-12-11): From and To dates, then the file downloads.
// Requires: $xlsx = ['title' => 'Download Loaded', 'note' => '...', 'action' => url(...), 'from' => 'Y-m-d', 'to' => 'Y-m-d'],
// optional 'choices' => ['name' => 'pick', 'items' => [[value, label, hint, dates?], ...]]: radios, the first checked; a choice with
// dates = false sends no dates (Now, Stock now only). The user 2026-12-11: Sheet preview Now/range, Stock sheets, Loaded shift.
$choices = $xlsx['choices'] ?? null;
$max = $xlsx['max'] ?? date('Y-m-d'); // 'max' = the last pickable date (the plan: days ahead)
?>
<button class="btn btn-sm btn-xlsx" type="button" title="Download Excel" aria-label="Download Excel (.xlsx)" data-xlsx-open><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/><path d="M8 13h8M8 17h8M12 11v8"/></svg><?= e($xlsx['label'] ?? '.xlsx') ?></button>
<dialog class="ml-confirm xlsx-dialog" aria-labelledby="xlsx_title">
  <form method="get" action="<?= e($xlsx['action']) ?>">
    <h2 class="ml-confirm-title" id="xlsx_title"><?= e($xlsx['title']) ?> (.xlsx)</h2><?php // Apple-style sheet (the user 2026-12-17): centred head, one grouped list, wide buttons ?>
    <p class="text-sm text-muted"><?= e($xlsx['note']) ?></p>
<?php if ($choices !== null): ?>
    <div class="xlsx-picks">
<?php foreach ($choices['items'] as $i => [$value, $label, $hint, $dates]): ?>
      <label class="xlsx-pick"><input type="radio" name="<?= e($choices['name']) ?>" value="<?= e($value) ?>" data-dates="<?= $dates ? '1' : '0' ?>"<?= $i === 0 ? ' checked' : '' ?>> <span><?= e($label) ?><?php if ($hint !== ''): ?><small class="text-muted"><?= e($hint) ?></small><?php endif; ?></span></label>
<?php endforeach; ?>
    </div>
<?php endif; ?>
    <div class="xlsx-dates">
      <label><span class="text-xs text-muted">From</span><input class="input" type="date" name="from" value="<?= e($xlsx['from']) ?>" max="<?= e($max) ?>" required></label>
      <label><span class="text-xs text-muted">To</span><input class="input" type="date" name="to" value="<?= e($xlsx['to']) ?>" max="<?= e($max) ?>" required></label>
    </div>
    <p class="text-xs plan-error" data-xlsx-error hidden>To must be on or after From.</p>
    <div class="ml-confirm-actions">
      <button class="btn xlsx-go" type="submit">Download</button>
      <button class="btn xlsx-cancel" type="button" data-xlsx-cancel>Cancel</button>
    </div>
  </form>
</dialog>
<script>
  (() => { // open, check the dates, close once the download starts
    const dialog = document.currentScript.previousElementSibling;
    const form = dialog.querySelector('form');
    const error = dialog.querySelector('[data-xlsx-error]');
    dialog.previousElementSibling.addEventListener('click', () => dialog.showModal());
    dialog.querySelector('[data-xlsx-cancel]').addEventListener('click', () => dialog.close());
    const range = () => form.querySelector('.xlsx-pick :checked')?.dataset.dates !== '0';
    const sync = () => { for (const n of ['from', 'to']) form.elements[n].disabled = !range(); form.querySelector('.xlsx-dates').hidden = !range(); }; // Now: no dates shown or sent
    form.addEventListener('input', () => { error.hidden = true; sync(); });
    sync();
    form.addEventListener('submit', (e) => {
      if (range() && form.elements.to.value < form.elements.from.value) { e.preventDefault(); error.hidden = false; return; }
      setTimeout(() => dialog.close(), 0);
    });
  })();
</script>
