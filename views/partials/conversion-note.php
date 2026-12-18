<?php
// The Note button and its modal (the user 2026-12-18: "Create nalang tayo ng Button tapos lalabas isang modal na mag create ng
// note"): a yellow note on one column, like an Excel comment, shown on the Preview, on the table's header and in the .xlsx.
// Saved per column in conversion_notes (migration 051); an empty note removes it. Requires: $notes (ConversionMonitor::notes()); $noteLink = true draws the button as a quiet link.
?>
<?php if (!empty($noteLink)): // the table page: a quiet link on the tab row (option C) ?>
<button class="conv-link" type="button" data-note-open title="Add or change a column's note"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M5 3h10l4 4v14H5z"/><path d="M9 11h6M9 15h4"/></svg>Note</button>
<?php else: ?>
<button class="btn btn-outline btn-sm" type="button" data-note-open title="Add or change a column's note">Note</button>
<?php endif; ?>
<dialog class="ml-confirm conv-note-dialog" aria-labelledby="note_title" data-url="<?= e(url('conversion/note')) ?>" data-token="<?= e(Auth::csrfToken()) ?>" data-notes="<?= e((string) json_encode($notes, JSON_UNESCAPED_UNICODE)) ?>">
  <form>
    <h2 class="ml-confirm-title" id="note_title">Note</h2>
    <p class="text-sm text-muted">A note on a column, like an Excel comment. It shows on the Preview, on the column's header and in the Excel. Empty = no note.</p>
    <label class="conv-note-field"><span class="text-xs text-muted">Column</span>
      <select class="input" name="column">
<?php foreach (array_keys(ConversionMonitor::COLUMNS) as $key): ?>
        <option value="<?= e($key) ?>"<?= $key === 'startup_plan' ? ' selected' : '' ?>><?= e(ConversionMonitor::columnName($key)) ?><?= isset($notes[$key]) ? ' · has a note' : '' ?></option>
<?php endforeach; ?>
      </select>
    </label>
    <label class="conv-note-field"><span class="text-xs text-muted">Note</span><textarea class="input" name="note" rows="8" maxlength="1000"></textarea></label>
    <p class="text-xs plan-error" data-note-error hidden></p>
    <div class="ml-confirm-actions"><button class="btn btn-sm btn-outline" type="button" data-note-cancel>Cancel</button><button class="btn btn-sm" type="submit">Save</button></div>
  </form>
</dialog>
<script>
  (() => { // open with the picked column's note, save it, then show the page again with the new note
    const dialog = document.currentScript.previousElementSibling;
    const form = dialog.querySelector('form');
    const error = dialog.querySelector('[data-note-error]');
    const notes = JSON.parse(dialog.dataset.notes || '{}');
    const fill = () => { form.elements.note.value = notes[form.elements.column.value] ?? ''; error.hidden = true; };
    dialog.previousElementSibling.addEventListener('click', () => { fill(); dialog.showModal(); form.elements.note.focus(); });
    dialog.querySelector('[data-note-cancel]').addEventListener('click', () => dialog.close());
    form.elements.column.addEventListener('change', fill);
    form.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      try {
        const res = await fetch(dialog.dataset.url, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': dialog.dataset.token },
          body: JSON.stringify({ column: form.elements.column.value, note: form.elements.note.value }),
        });
        const data = await res.json();
        if (!data.ok) throw new Error(data.error);
        location.reload();
      } catch (e) {
        error.textContent = e.message && e.message !== 'invalid' ? e.message : 'Not saved. Try again.';
        error.hidden = false;
      }
    });
  })();
</script>
