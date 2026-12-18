import { tablePager } from './modules/table-pager.js?v=2'; // bump ?v= when the module changes

// Plan -> Masterlist (option A, the user 2026-12-01): search the table, pick a row into the edit panel; a search that finds nothing offers "Add it as a new part".
const search = document.querySelector('#ml_search');
const rows = [...document.querySelectorAll('#ml_rows tr')];
const form = document.querySelector('#ml_form');
const title = document.querySelector('#ml_title');
const save = document.querySelector('#ml_save');
const addLabel = form.dataset.addLabel || 'Add to masterlist'; // a planner sends a request, the super / sub admin adds at once (2026-12-04)
const fields = ['id', 'part_code', 'mold', 'extra', 'part_name', 'material', 'cavity', 'pw', 'rw', 'tonnage', 'cycle_time', 'machines'];
const words = new Map(rows.map((tr) => [tr, tr.textContent.toLowerCase().replace(/-/g, '') + ' ' + tr.dataset.row.toLowerCase() + (tr.dataset.gap !== undefined ? ' missing' : '')])); // "missing" finds the red rows
let card = 'all'; // the header card picked: all | missing | nomachine | noct | new
const inCard = { all: () => true, missing: (tr) => tr.dataset.gap !== undefined, nomachine: (tr) => JSON.parse(tr.dataset.row).machines === '', noct: (tr) => { const r = JSON.parse(tr.dataset.row); return r.tonnage === '' || r.cycle_time === ''; }, new: () => false };
const requestRows = document.querySelector('.ml-requests'); // new parts waiting for approval

const matches = (tr) => {
  const q = search.value.trim().toLowerCase().replace(/-/g, '').split(/\s+/).filter(Boolean); // dashes ignored: 154852303 finds 1548523-03
  return inCard[card](tr) && q.every((w) => words.get(tr).includes(w));
};
// 50 rows a page: 788 rows laid out at once made the page slow to open (2026-12-16)
const pager = tablePager(document.querySelector('#ml_pager'), '#ml_rows tr', matches, 50);

function filter() {
  const { matches: shown } = pager.reset();
  if (requestRows) requestRows.hidden = card !== 'all' && card !== 'new';
  document.querySelector('#ml_none').hidden = shown > 0 || card === 'new';
}

// The edit panel is a drawer from the right (the user 2026-12-15): it opens with a row, + New part or Add; Cancel, Esc and the dim close it.
const dim = document.querySelector('#ml_dim');
function openDrawer() {
  document.documentElement.style.setProperty('--drawer-top', (document.querySelector('.arc-header')?.getBoundingClientRect().bottom ?? 0) + 'px'); // under the header, so the bell stays in reach
  form.inert = false;
  form.classList.add('is-open');
  dim.classList.add('is-open');
}
function closeDrawer() {
  form.classList.remove('is-open');
  dim.classList.remove('is-open');
  form.inert = true;
}

function fill(row, heading) {
  openDrawer();
  for (const f of fields) form.elements[f].value = row[f] ?? '';
  title.textContent = heading;
  save.disabled = false;
  save.textContent = row.id ? 'Save' : addLabel;
  // a new part needs Tonnage and CT; a listed one can be saved without them for now (the user 2026-12-17)
  for (const f of ['tonnage', 'cycle_time']) form.elements[f].required = !row.id;
}

function pick(tr) {
  rows.forEach((r) => r.removeAttribute('aria-selected'));
  tr.setAttribute('aria-selected', 'true');
  const row = JSON.parse(tr.dataset.row);
  fill(row, row.part_code + ' #' + row.mold + (row.extra ? ' ' + row.extra : ''));
}

for (const tr of rows) {
  tr.addEventListener('click', () => {
    if (slid) { slid = false; return; } // the end of a slide is not a pick
    if (openRow) { const was = openRow; shut(); if (was === tr) return; } // a tap closes an open Delete first
    pick(tr);
  });
  tr.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') pick(tr);
    if (e.key === 'Delete') askDelete(tr); // the keyboard way to the same confirm
  });
}

// Slide a row left to delete (option A, the user 2026-12-03): mouse or finger; past half way it stays open with a red
// Delete in the space it left; Delete asks first (dialog), then POST /planner/masterlist/delete.
const SLIDE = 96; // px = .ml-del width (6rem)
const delDlg = document.querySelector('#ml_delete');
const delBtn = Object.assign(document.createElement('button'), { type: 'button', className: 'ml-del' });
delBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>Delete';
let openRow = null;
let slid = false;
let drag = null;
function shut() {
  openRow?.classList.remove('is-swiped');
  openRow = null;
  delBtn.remove();
}
function askDelete(tr) {
  const row = JSON.parse(tr.dataset.row);
  const name = row.part_code + ' #' + row.mold + (row.extra ? ' ' + row.extra : '');
  document.querySelector('#ml_delete_id').value = row.id;
  document.querySelector('#ml_delete_title').textContent = `Delete ${name}?`;
  document.querySelector('#ml_delete_text').textContent = (row.machines ? `Its PW, RW and machines (${row.machines}) go too.` : 'Its PW and RW go too.') + ' Runs already planned keep their name.';
  delDlg.returnTo = tr;
  delDlg.showModal();
}
delBtn.addEventListener('click', (e) => { e.stopPropagation(); if (openRow) askDelete(openRow); });
document.querySelector('#ml_delete_cancel').addEventListener('click', () => delDlg.close());
delDlg.addEventListener('close', () => { shut(); delDlg.returnTo?.focus(); });

for (const tr of rows) {
  tr.addEventListener('pointerdown', (e) => {
    if (e.button !== 0 || e.target.closest('.ml-del')) return;
    drag = { tr, x: e.clientX, y: e.clientY, base: tr === openRow ? -SLIDE : 0, on: false };
  });
}
document.addEventListener('pointermove', (e) => {
  if (!drag) return;
  const dx = e.clientX - drag.x;
  if (!drag.on) {
    if (Math.abs(dx) < 8 || Math.abs(e.clientY - drag.y) > Math.abs(dx)) return; // a tap or an up / down scroll
    drag.on = true;
    if (openRow && openRow !== drag.tr) shut();
    drag.tr.classList.add('is-dragging');
    drag.tr.lastElementChild.append(delBtn);
  }
  getSelection()?.removeAllRanges(); // a mouse drag must not select the row's text
  drag.tr.style.transform = `translateX(${Math.max(-SLIDE, Math.min(0, drag.base + dx))}px)`;
});
function endDrag(e) {
  if (!drag) return;
  const { tr, on, base, x } = drag;
  drag = null;
  if (!on) return;
  slid = true; // the click that follows is not a pick
  setTimeout(() => { slid = false; }, 0);
  tr.classList.remove('is-dragging');
  tr.style.transform = '';
  if (base + e.clientX - x < -SLIDE / 2) {
    tr.classList.add('is-swiped');
    openRow = tr;
  } else {
    if (openRow === tr) openRow = null;
    shut();
  }
}
document.addEventListener('pointerup', endDrag);
document.addEventListener('pointercancel', endDrag);
search.addEventListener('input', filter);
// "+ New part" beside the search (the user 2026-12-15, design A): an empty panel for a new part + mold
document.querySelector('#ml_new').addEventListener('click', () => {
  rows.forEach((r) => r.removeAttribute('aria-selected'));
  fill({}, 'New part + mold');
  form.elements.part_code.focus();
});
document.querySelector('#ml_add').addEventListener('click', () => {
  rows.forEach((r) => r.removeAttribute('aria-selected'));
  const [code, mold] = search.value.split('#').map((s) => s.trim()); // "1580906-00 #4" -> Part Code + Mold #
  fill({ part_code: code ?? '', mold: mold ?? '' }, 'New part + mold');
  form.elements[mold ? 'part_name' : 'mold'].focus();
});
// typing straight into the empty panel (no row picked) is an Add (the user 2026-12-01: "add kasi yun bago"); a part + mold already listed is refused
form.addEventListener('input', () => {
  if (!save.disabled) return;
  save.disabled = false;
  save.textContent = addLabel;
  title.textContent = 'New part + mold';
});
document.querySelector('#ml_cancel').addEventListener('click', () => {
  rows.forEach((r) => r.removeAttribute('aria-selected'));
  form.reset();
  title.textContent = 'Pick a row to edit, or fill in to add a new part';
  save.disabled = true;
  closeDrawer();
});
dim.addEventListener('click', () => document.querySelector('#ml_cancel').click());
document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && form.classList.contains('is-open') && !delDlg.open) document.querySelector('#ml_cancel').click(); });

// after a save: a refused row comes back as typed; a saved one is found by the search (its Part Code) and opened
if (form.dataset.typed) {
  const typed = JSON.parse(form.dataset.typed);
  fill(typed, typed.id ? 'Not saved: ' + typed.part_code : 'New part + mold');
} else if (search.value) {
  filter();
  const hits = rows.filter(matches);
  if (hits.length === 1) pick(hits[0]);
}
filter();

// Opened from the Plan (a part with no Cavity / PW / RW, 2026-12-10): ?mold= picks that mold's row (or starts it as a new
// part + mold). No way back on purpose: the Plan in the sidebar brings the unfinished run back (the user 2026-12-10).
const params = new URLSearchParams(location.search);
if (params.get('from') === 'plan' && !form.dataset.typed && search.value) {
  const mold = params.get('mold') ?? '';
  const shown = rows.filter(matches);
  const hit = shown.find((tr) => mold !== '' && JSON.parse(tr.dataset.row).mold === mold) ?? (shown.length === 1 && mold === '' ? shown[0] : null);
  if (hit) { pick(hit); hit.scrollIntoView({ block: 'nearest' }); form.elements.cavity.focus(); }
  else if (!shown.length || mold !== '') fill({ part_code: search.value, mold }, 'New part + mold');
}
// The header cards (the user 2026-12-15): each one shows only its rows.
document.querySelectorAll('.ml-card').forEach((b) => b.addEventListener('click', () => {
  card = b.dataset.card;
  document.querySelectorAll('.ml-card').forEach((c) => c.setAttribute('aria-pressed', String(c === b)));
  filter();
}));

// Sort by Cav. / PW / RW (the user 2026-12-11: many wrong 0s, mostly PW and RW): smallest first, so empty and 0 come to
// the top; a second click turns it around, a third gives back the masterlist order.
const tbody = document.querySelector('#ml_rows');
const sortValue = (tr, key) => { const v = JSON.parse(tr.dataset.row)[key]; return v === null || v === '' ? -1 : Number(v); }; // empty before 0
document.querySelectorAll('.ml-table th[data-sort]').forEach((th) => th.querySelector('button').addEventListener('click', () => {
  const next = { none: 'ascending', ascending: 'descending', descending: 'none' }[th.getAttribute('aria-sort') ?? 'none'];
  document.querySelectorAll('.ml-table th[data-sort]').forEach((h) => h.removeAttribute('aria-sort'));
  if (next !== 'none') th.setAttribute('aria-sort', next);
  const key = th.dataset.sort;
  const order = next === 'none' ? rows : [...rows].sort((a, b) => (sortValue(a, key) - sortValue(b, key)) * (next === 'ascending' ? 1 : -1));
  tbody.append(...order);
  pager.reset();
}));
