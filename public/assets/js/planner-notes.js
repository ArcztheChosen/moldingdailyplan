// Notes page of the Plan: the yellow "FOR PACKING ..." boxes of the Excel, on a board with one row per line. A note is a
// yellow chip: drag it to another row, click it to edit or remove it, and "+ note" in a row adds a note beside that line
// (the only way to add one, the user 2026-11-28). The panel on the right is a PREVIEW of the notes only, the way they print
// in the Excel: each line with its big yellow boxes; it follows every keystroke.
// Several notes may share a line. The notes are stored for the shift (plan_notes) and shared by every planner (the
// user's request, 2026-11-17), so the board reloads every 30 seconds; when two planners edit the same note, the last
// save wins, and each note says who edited it last.
const MAX_NOTES = 20;
const REFRESH_MS = 30000;
const page = document.querySelector('#notes_page');
const board = document.querySelector('#notes_board');
const side = document.querySelector('#note_side');
const message = document.querySelector('#notes_message');
const lineNumber = (name) => (name.match(/\d+/) ?? [name])[0]; // "Line 3" -> "3"
let lines = []; // the line numbers, from the plan data
const BOTTOM = '0'; // "Under Line 7": under the last line, beside the legend in the Excel (the user 2026-12-01)
const places = () => [...lines, BOTTOM];
const placeName = (row) => (row === '' ? 'Not placed' : row === BOTTOM ? `Under Line ${lines.at(-1) ?? ''}` : `Line ${row}`);
let items = []; // {id: null until saved, t: text, line: a line number as text or '', by, at}
let editing = -1; // index of the note being edited
let dragged = -1;
let pending = 0; // saves still on their way; the board does not reload under them

function el(tag, className, value, parent) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (value !== undefined) node.textContent = value; // textContent only: it is typed text
  if (parent) parent.append(node);
  return node;
}

async function post(url, body) {
  try {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': page.dataset.token },
      body: JSON.stringify(body),
    });
    return { status: res.status, data: await res.json().catch(() => null) };
  } catch {
    return { status: 0, data: null };
  }
}

function showError(text) {
  message.textContent = text;
  message.hidden = false;
}

// Saves are queued per note, so a new note is created once and the next saves use its id.
function queue(item, job) {
  pending++;
  item.queue = (item.queue ?? Promise.resolve()).then(job).finally(() => { pending--; });
}

function save(item) {
  clearTimeout(item.timer);
  queue(item, async () => {
    const text = item.t.trim();
    if (item.removed || text === '') return; // an empty note is never stored
    const { status, data } = await post(page.dataset.saveUrl, { id: item.id, text, line: item.line === '' ? null : Number(item.line) });
    if (data?.ok) {
      item.id = data.id;
      item.by = page.dataset.me;
      item.at = new Date().toTimeString().slice(0, 5);
      message.hidden = true;
      refreshSheet();
    } else if (status === 404) { // another planner removed it
      items = items.filter((i) => i !== item);
      editing = -1;
      draw();
      showError('That note was removed by another planner.');
    } else {
      showError(data?.error === 'too_many' ? `Up to ${MAX_NOTES} notes per shift.` : 'Could not save the note. Check the connection and try again.');
    }
  });
}

// While typing, wait a little so not every key is a request.
function saveSoon(item) {
  clearTimeout(item.timer);
  item.timer = setTimeout(() => save(item), 500);
}

function remove(item) {
  clearTimeout(item.timer);
  item.removed = true;
  items = items.filter((i) => i !== item);
  queue(item, async () => {
    if (item.id === null) return;
    const { data } = await post(page.dataset.removeUrl, { id: item.id });
    if (!data?.ok) showError('Could not remove the note. Reload and try again.');
    else refreshSheet();
  });
}

// Leaves edit mode; a note left empty is dropped.
function finish() {
  const item = items[editing];
  editing = -1;
  if (item && item.t.trim() === '') remove(item);
  else if (item) save(item);
  draw();
}

const edited = (item) => (item.by ? `Edited by ${item.by} · ${item.at}` : '');

let readOnly = false;

function chip(index) {
  const item = items[index];
  if (readOnly) return el('span', 'note-chip', item.t.trim());
  const c = el('button', 'note-chip', item.t.trim());
  c.type = 'button';
  c.draggable = true;
  c.title = [edited(item), 'Click to edit, drag to another line'].filter(Boolean).join('. ');
  c.addEventListener('click', () => { editing = index; draw(); board.querySelector('.note-edit input').focus(); });
  c.addEventListener('dragstart', (event) => { dragged = index; event.dataTransfer.setData('text/plain', String(index)); });
  return c;
}

// The editor of one note: text, the line (the way to move it on a phone, where nothing is dragged), Done and Remove.
function editor(index) {
  const item = items[index];
  const box = el('div', 'note-edit');
  const text = el('input', 'input', undefined, box);
  Object.assign(text, { type: 'text', maxLength: 200, placeholder: 'FOR PACKING ...', value: item.t, autocomplete: 'off' });
  text.setAttribute('aria-label', 'Note text');
  text.addEventListener('input', () => { item.t = text.value; saveSoon(item); }); // saved as the planner types; the Excel preview follows each save
  text.addEventListener('keydown', (event) => { if (event.key === 'Enter' || event.key === 'Escape') { event.preventDefault(); finish(); } });
  const row = el('div', 'note-edit-row', undefined, box);
  const select = el('select', 'input', undefined, row);
  select.setAttribute('aria-label', 'Beside line');
  el('option', undefined, 'Not placed', select).value = '';
  for (const place of places()) el('option', undefined, placeName(place), select).value = place;
  select.value = places().includes(item.line) ? item.line : '';
  select.addEventListener('change', () => { item.line = select.value; save(item); draw(); board.querySelector('.note-edit input').focus(); });
  const done = el('button', 'btn btn-sm', 'Done', row);
  const removeBtn = el('button', 'btn btn-outline btn-sm', 'Remove', row);
  done.type = removeBtn.type = 'button';
  done.addEventListener('click', finish);
  removeBtn.addEventListener('click', () => { editing = -1; remove(item); draw(); });
  if (item.by) el('span', 'text-xs text-muted', edited(item), box);
  return box;
}

function draw() {
  board.textContent = '';
  const placed = (item) => (places().includes(item.line) ? item.line : '');
  // The "Not placed" row (a new note starts there) shows only while some note has no line; the Excel then finds a place for it.
  for (const row of items.some((item) => placed(item) === '') ? ['', ...places()] : places()) {
    const wrap = el('div', 'board-row', undefined, board);
    el('span', 'board-row-name', placeName(row), wrap);
    const cells = el('div', 'board-cells', undefined, wrap);
    items.forEach((item, i) => {
      if (placed(item) === row) cells.append(i === editing ? editor(i) : chip(i));
    });
    if (row !== '' && items.length < MAX_NOTES && !readOnly) {
      const add = el('button', 'board-plus', '+ note', cells);
      add.type = 'button';
      add.addEventListener('click', () => { items.push({ id: null, t: '', line: row }); editing = items.length - 1; draw(); board.querySelector('.note-edit input').focus(); });
    }
    cells.addEventListener('dragover', (event) => { event.preventDefault(); cells.classList.add('is-over'); });
    cells.addEventListener('dragleave', () => cells.classList.remove('is-over'));
    cells.addEventListener('drop', (event) => {
      event.preventDefault();
      const item = items[dragged];
      dragged = -1;
      if (!item) return;
      item.line = row;
      save(item);
      draw();
    });
  }
}

// The Excel preview on the right (the user 2026-11-28: "preview siya ng excel katulad nung preview"): the same sheet as the
// Sheet preview (GET /planner/sheet), fitted to the panel's width, fetched again a moment after a note is saved, moved or
// removed, so the yellow boxes show where they print.
const sheetBox = document.querySelector('#sheet_scale');
let sheetTimer = 0;
async function loadSheet() {
  try {
    const res = await fetch(side.dataset.sheetUrl, { headers: { Accept: 'text/html' } });
    if (!res.ok) throw new Error('bad answer');
    sheetBox.innerHTML = await res.text(); // built by PlanExcel::html on our own server, every text escaped there
    fitSheet();
  } catch {
    sheetBox.textContent = 'Could not load the Excel preview.';
  }
}
function fitSheet() {
  const sheet = sheetBox.querySelector('.xl-sheet');
  if (!sheet) return;
  sheet.style.transform = '';
  for (const td of sheet.querySelectorAll('.xl-shrink')) { // Excel's shrink to fit, as on the Sheet preview
    if (td.scrollWidth > td.clientWidth) td.style.fontSize = `${Math.floor(parseFloat(getComputedStyle(td).fontSize) * (td.clientWidth - 8) / td.scrollWidth)}px`;
  }
  const scale = Math.min(1, (sheetBox.parentElement.clientWidth - 2) / sheet.offsetWidth);
  sheet.style.transform = `scale(${scale})`;
  sheetBox.style.width = `${Math.round(sheet.offsetWidth * scale)}px`;
  sheetBox.style.height = `${Math.round(sheet.offsetHeight * scale)}px`;
}
function refreshSheet() {
  clearTimeout(sheetTimer);
  sheetTimer = setTimeout(async () => { await Promise.all(items.map((i) => i.queue)); loadSheet(); }, 700); // after the saves land
}
window.addEventListener('resize', fitSheet);

// The splitter between the board and the preview (the user 2026-11-28): drag it (or arrow keys) to size the preview.
// The board's width is remembered in this browser.
const split = document.querySelector('#notes_split');
const layout = split.parentElement;
const WIDTH_KEY = 'plan_board_notes_width';
const MIN_BOARD = 288, MIN_SHEET = 320; // px
function setBoard(px, save = true) {
  const max = layout.clientWidth - 68 - 32 - MIN_SHEET; // minus the rail and the gaps
  const w = Math.round(Math.max(MIN_BOARD, Math.min(max, px)));
  layout.style.setProperty('--notes-board', `${w}px`);
  split.setAttribute('aria-valuenow', String(w));
  if (save) try { localStorage.setItem(WIDTH_KEY, String(w)); } catch { /* private window: not remembered */ }
  fitSheet();
}
try { const w = Number(localStorage.getItem(WIDTH_KEY)); if (w) setBoard(w, false); } catch { /* nothing remembered */ }
const boardEl = split.previousElementSibling;
split.addEventListener('pointerdown', (e) => {
  e.preventDefault();
  split.setPointerCapture(e.pointerId);
  split.classList.add('is-dragging');
  const startX = e.clientX, startW = boardEl.getBoundingClientRect().width;
  const move = (ev) => setBoard(startW + ev.clientX - startX, false);
  split.addEventListener('pointermove', move);
  split.addEventListener('pointerup', () => {
    split.removeEventListener('pointermove', move);
    split.classList.remove('is-dragging');
    setBoard(boardEl.getBoundingClientRect().width);
  }, { once: true });
});
split.addEventListener('keydown', (e) => {
  const step = { ArrowLeft: -32, ArrowRight: 32 }[e.key];
  if (!step) return;
  e.preventDefault();
  setBoard(boardEl.getBoundingClientRect().width + step);
});
split.addEventListener('dblclick', () => { layout.style.removeProperty('--notes-board'); try { localStorage.removeItem(WIDTH_KEY); } catch { /* ignore */ } fitSheet(); });

// The line numbers and the notes come from the plan data (the same data as the Plan page).
async function load() {
  const res = await fetch(page.dataset.url, { headers: { Accept: 'application/json' } });
  const body = await res.json();
  if (!body?.ok) throw new Error('bad answer');
  lines = body.lines.map((l) => lineNumber(l.name)); // every line (the user, 2026-11-25; was only Lines 3, 5 and 7)
  readOnly = !!body.read_only; // an ended shift: the notes are shown, not changed (the user, 2026-11-19, 2026-12-14)
  items = body.notes.map((n) => ({ id: n.id, t: n.text, line: n.line === null ? '' : String(n.line), by: n.by, at: n.at }));
}

try {
  await load();
  message.hidden = true;
  draw();
  loadSheet();
} catch {
  message.textContent = 'Could not load the notes page. Reload and try again.';
}

// Picks up what the other planners changed; never while a note is open or a save is on its way, so nothing typed is lost.
setInterval(async () => {
  if (editing >= 0 || pending > 0 || dragged >= 0 || document.hidden) return;
  try {
    await load();
    if (editing < 0 && pending === 0) { draw(); loadSheet(); }
  } catch { /* try again on the next round */ }
}, REFRESH_MS);
