// Conversion Monitoring (2026-12-17): a typed cell saves when it is left, then its row shows the new Total / Diff.
const root = document.querySelector('#conv');
const ended = root?.dataset.ended === '1';

// 0730 / 730 -> 07:30 (24 hours)
const asTime = (v) => {
  const d = v.replace(/\D/g, '');
  return /^\d{3,4}$/.test(d) && !v.includes(':') ? d.padStart(4, '0').replace(/^(\d\d)(\d\d)$/, '$1:$2') : v;
};

function show(tr, row) {
  const cell = (k) => tr.querySelector(`[data-out="${k}"]`);
  cell('total').textContent = row.total ?? '';
  cell('total').toggleAttribute('data-over', row.over);
  tr.querySelector('.conv-remarks').classList.toggle('is-needed', ended && row.priority !== null && !row.startup_actual && !(row.remarks ?? '').trim());
  hint(tr.querySelector('.conv-remarks'));
}

// a run not converted when its shift ended asks why (the Excel's note on DATE)
const hint = (td) => { const i = td.querySelector('.conv-in'); if (i) i.placeholder = td.classList.contains('is-needed') ? 'Why not converted?' : ''; };
document.querySelectorAll('.conv-remarks').forEach(hint);

root?.addEventListener('change', async (ev) => {
  const input = ev.target.closest('.conv-in');
  if (!input) return;
  if (input.inputMode === 'numeric') input.value = asTime(input.value.trim());
  const tr = input.closest('tr');
  const msg = document.querySelector('#conv_msg');
  input.classList.remove('is-error', 'is-saved');
  input.removeAttribute('title');
  msg.textContent = '';
  try {
    const res = await fetch(root.dataset.saveUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': root.dataset.token },
      body: JSON.stringify({ id: Number(tr.dataset.id), field: input.dataset.field, value: input.value }),
    });
    const data = await res.json();
    if (!data.ok) throw new Error(data.error === 'not_found' ? 'This run is gone from the Plan. Reload the page.' : data.error);
    show(tr, data.row);
    input.classList.add('is-saved');
    setTimeout(() => input.classList.remove('is-saved'), 1200);
  } catch (e) {
    input.classList.add('is-error');
    input.title = e.message && e.message !== 'invalid' ? e.message : 'Not saved. Try again.';
    msg.textContent = `${tr.children[2].textContent}: ${input.title}`;
  }
});
