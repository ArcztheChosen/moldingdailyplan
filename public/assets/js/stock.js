// Production stock (2026-12-04): the search filters the material rows in the page (no request); the shift picker loads by itself;
// every minute the cards, the pools and the Movements panel are fetched again (the pools are the stock NOW, so on any shift).
import { tablePager } from './modules/table-pager.js?v=2'; // bump ?v= when the module changes

const search = document.querySelector('#stock_search');
const none = document.querySelector('#stock_none');

// The column names are dropdowns: Material / Type show one value, a kg column sorts or hides its empty (0) rows.
const picks = [...document.querySelectorAll('.th-pick select')];
const clear = document.querySelector('#stock_clear');
const cellText = (tr, s) => tr.cells[s.dataset.col].textContent.trim();
const cellKg = (tr, s) => Number(tr.cells[s.dataset.col].dataset.v);

const matches = (tr) => search.value.trim().toLowerCase().split(/\s+/).every((w) => tr.textContent.toLowerCase().includes(w))
  && picks.every((s) => {
    if (s.dataset.kind === 'text') return s.value === '' || cellText(tr, s) === s.value;
    return s.value !== 'has' || cellKg(tr, s) !== 0;
  });

// Fills Material / Type from all the rows and puts the rows in the picked order (empty kg last, like Excel's blanks).
function arrange() {
  if (!search) return;
  const body = document.querySelector('#stock_rows');
  const rows = [...body.rows];
  rows.forEach((tr, i) => { tr.dataset.i ??= i; }); // the order the server sent: by name
  for (const s of picks.filter((p) => p.dataset.kind === 'text')) {
    const { value } = s;
    const options = new Set(rows.map((tr) => cellText(tr, s)).filter(Boolean));
    if (value) options.add(value); // the pick stays even when it left the pool
    s.replaceChildren(new Option('All', ''), ...[...options].sort((a, b) => a.localeCompare(b)).map((o) => new Option(o)));
    s.value = value;
  }
  const sort = picks.find((s) => s.value === 'asc' || s.value === 'desc');
  const bySort = (a, b) => (cellKg(a, sort) === 0) - (cellKg(b, sort) === 0) || (cellKg(a, sort) - cellKg(b, sort)) * (sort.value === 'asc' ? 1 : -1);
  body.append(...rows.sort((a, b) => (sort ? bySort(a, b) : 0) || a.dataset.i - b.dataset.i));
  for (const s of picks) s.closest('th').dataset.on = s.value && (s.dataset.kind === 'text' ? 'only' : s.value);
  clear.hidden = !picks.some((s) => s.value);
}
// null when a card is pressed: the incoming list has no search and is paged by the server
const pager = search && tablePager(document.querySelector('#stock_pager'), '#stock_rows tr', matches, 1e6); // every row is shown; the box below scrolls and shows 10 at a time

function filter(toFirstPage = false) {
  if (!pager) return;
  const { total, matches: shown } = toFirstPage ? pager.reset() : pager.draw();
  none.textContent = total ? 'No material matches.' : 'No material in the molding area.';
  none.hidden = shown > 0;
  fitScroll();
  drawList();
}

// List view (option B, the user 2026-12-17): the same rows as the table (same search and filters), a list and the picked
// material's kg and this shift's movements beside it. The pick is by name, so it stays through the minute refresh.
const VIEW_KEY = 'plan_board_stock_view';
let picked = '';
const make = (tag, className, text = '') => Object.assign(document.createElement(tag), { className, textContent: text });

function drawList() {
  const split = document.querySelector('#pools_split');
  if (!split) return;
  const isList = document.querySelector('[name="stock_view"]:checked')?.value === 'list';
  split.hidden = !isList;
  document.querySelector('#pools_scroll').hidden = isList;
  if (!isList) return;
  const rows = [...document.querySelectorAll('#stock_rows tr')].filter((tr) => !tr.hidden);
  const current = rows.find((tr) => tr.cells[0].textContent.trim() === picked) ?? rows[0];
  const list = document.querySelector('#pools_list');
  const top = list.scrollTop;
  list.replaceChildren(...rows.map((tr) => {
    const name = tr.cells[0].textContent.trim();
    const button = make('button', '');
    button.type = 'button';
    button.setAttribute('aria-pressed', String(tr === current));
    button.append(make('span', '', name), make('b', '', tr.cells[5].textContent.trim()));
    button.addEventListener('click', () => { picked = name; drawList(); list.querySelector('[aria-pressed="true"]')?.focus(); });
    return button;
  }));
  list.scrollTop = top;

  const detail = document.querySelector('#pools_detail');
  if (!current) { detail.replaceChildren(); return; }
  const cell = (i) => current.cells[i].textContent.trim();
  const tiles = make('div', 'pools-tiles');
  for (const [i, label] of [[2, 'Virgin'], [3, 'Recycled'], [4, 'Mixed']]) {
    const tile = make('div', '');
    tile.append(make('span', 'text-xs text-muted', label), make('b', '', cell(i)));
    tiles.append(tile);
  }
  const moves = [...document.querySelectorAll('#move_rows tr')].filter((tr) => tr.dataset.name === cell(0)).map((tr) => {
    const line = make('p', 'pools-move text-sm');
    line.append(...[0, 1, 4].map((i) => make('span', '', tr.cells[i].textContent.trim())));
    return line;
  });
  detail.replaceChildren(
    make('h2', 'pools-name', cell(0)), make('p', 'text-xs text-muted', cell(1)), make('p', 'pools-total', `${cell(5)} kg`), tiles,
    make('p', 'text-xs text-muted', moves.length ? 'Movements this shift' : 'No movement this shift.'), ...moves,
  );
}

for (const radio of document.querySelectorAll('[name="stock_view"]')) {
  try { radio.checked = (localStorage.getItem(VIEW_KEY) ?? 'table') === radio.value; } catch { /* private window */ }
  radio.addEventListener('change', () => {
    try { localStorage.setItem(VIEW_KEY, radio.value); } catch { /* not remembered */ }
    drawList();
    fitScroll();
  });
}
drawList();

// The box is as tall as the header + 10 rows; the rest scrolls (the user, 2026-12-15).
function fitScroll() {
  const box = document.querySelector('#pools_scroll');
  if (!box) return;
  const rows = [...box.querySelectorAll('#stock_rows tr')].filter((tr) => !tr.hidden).slice(0, 10);
  const head = box.querySelector('thead').offsetHeight;
  box.style.maxHeight = innerWidth < 640 ? '' : `${head + rows.reduce((h, tr) => h + tr.offsetHeight, 0)}px`;
}

// Machine + Material above the Movements feed; the panel is swapped by refresh(), so the elements are looked up each time.
function filterMoves() {
  const machine = document.querySelector('#move_machine')?.value ?? '';
  const name = document.querySelector('#move_name')?.value ?? '';
  const action = document.querySelector('.move-counts [aria-pressed="true"]')?.dataset.action ?? '';
  const rows = [...document.querySelectorAll('#move_rows tr')];
  for (const tr of rows) tr.hidden = (machine !== '' && tr.dataset.machine !== machine) || (name !== '' && tr.dataset.name !== name) || (action !== '' && tr.dataset.action !== action);
  const shown = rows.filter((tr) => !tr.hidden).length;
  const none = document.querySelector('#move_none');
  if (none) none.hidden = !rows.length || shown > 0;
  const foot = document.querySelector('#move_foot');
  if (foot) foot.textContent = shown === rows.length ? `${rows.length} movements in this shift` : `${shown} of ${rows.length} movements`;
}

// Light refresh (the user 2026-12-04: "1m, hindi mabigat"): one GET of this page, only these parts are swapped, the search stays; not while the tab is hidden.
async function refresh() {
  if (document.hidden || document.activeElement?.closest('.stock-shift, .stock-pick, .th-pick')) return; // not while the picker is being used
  try {
    const res = await fetch(location.href, { headers: { 'X-Requested-With': 'fetch' } });
    if (!res.ok || res.redirected) return; // logged out: leave the page as it is
    const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
    const picked = ['#move_machine', '#move_name'].map((sel) => [sel, document.querySelector(sel)?.value ?? '']);
    const action = document.querySelector('.move-counts [aria-pressed="true"]')?.dataset.action;
    for (const sel of ['.stock-kpis', '#stock_count', '#stock_rows', '#stock_in', '.stock-moves']) {
      const fresh = doc.querySelector(sel);
      if (fresh) document.querySelector(sel)?.replaceWith(fresh);
    }
    for (const [sel, value] of picked) {
      const select = document.querySelector(sel);
      if (select && [...select.options].some((o) => o.value === value)) select.value = value;
    }
    if (action) { // the fresh panel starts on All: put the picked action back
      document.querySelector('.move-counts [data-action=""]')?.setAttribute('aria-pressed', 'false');
      document.querySelector(`.move-counts [data-action="${action}"]`)?.setAttribute('aria-pressed', 'true');
    }
    filterMoves();
    arrange();
    filter();
  } catch { /* offline: try again next minute */ }
}

search?.addEventListener('input', () => filter(true));
for (const s of picks) {
  s.addEventListener('change', () => {
    if (s.value === 'asc' || s.value === 'desc') { // one sort at a time
      for (const other of picks) if (other !== s && (other.value === 'asc' || other.value === 'desc')) other.value = '';
    }
    arrange();
    filter(true);
  });
}
clear?.addEventListener('click', () => {
  for (const s of picks) s.value = '';
  arrange();
  filter(true);
});
arrange();
filter();
// The date / Day-Night picker loads the shift by itself, no Show button (the user 2026-12-04: "hindi ba automatic to?"); delegated: the panel is swapped by refresh().
document.addEventListener('change', (e) => {
  e.target.closest('.stock-shift')?.requestSubmit();
  if (e.target.closest('.stock-pick')) filterMoves();
});
// A count button lists only its action; All (data-action empty) lists everything.
document.addEventListener('click', (e) => {
  const chip = e.target.closest('.move-counts button');
  if (!chip) return;
  for (const b of chip.parentElement.children) b.setAttribute('aria-pressed', String(b === chip));
  filterMoves();
});
// Production pools / Movements tabs (the user 2026-12-15): no reload; ?tab=moves stays in the address so a refresh or a shift pick keeps the tab.
document.addEventListener('click', (e) => {
  const tab = e.target.closest('.stock-tabs button')?.dataset.tab;
  if (!tab) return;
  document.querySelector('#panel_pools')?.toggleAttribute('hidden', tab !== 'pools');
  document.querySelector('.stock-moves')?.toggleAttribute('hidden', tab !== 'moves');
  for (const b of document.querySelectorAll('.stock-tabs button')) b.setAttribute('aria-selected', String(b.dataset.tab === tab));
  if (tab === 'pools') fitScroll(); // the box was measured while hidden (0 high) when the page opened on Movements
  const url = new URL(location.href);
  if (tab === 'moves') url.searchParams.set('tab', 'moves'); else url.searchParams.delete('tab');
  history.replaceState(null, '', url);
});
setInterval(refresh, 60000);
