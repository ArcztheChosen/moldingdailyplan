// Board: every machine of each line as a card, like a column of the planner's Excel (name, code, material, target,
// mats), colored by its last resin scan today compared with the current plan. Read only.
import { filterAlerts, kindsOf } from './modules/alert-filter.js?v=1'; // the two dropdowns of every alert list (bell, Alert history, the Plan bell); bump ?v= when it changes
import { pickLine, renderLineTabs } from './modules/line-tabs.js?v=3'; // shortcut: bump ?v= when line-tabs.js changes (a static import cannot use asset()), until there is a build step

const board = document.querySelector('#board');
const ALL_LINES = board.hasAttribute('data-all'); // /board: every line stacked, no tabs (the user, 2026-11-20)
const DIFF = board.hasAttribute('data-diff'); // /dashboard/different: only the machines different from the plan (2026-12-08)
const LINE_KEY = 'plan_board_dashboard_line'; // the Dashboard's remembered tab
const boardLines = document.querySelector('#board_lines');
const boardUpdated = document.querySelector('#board_updated');
const STATUS = { ready: 'Ready to scan', ok: 'OK', wrong: 'WRONG', noplan: 'No plan' };
// What a WRONG card says in its red strip, from the last scan (the user's request, 2026-11-16: say what exactly is wrong).
const WHY = { part: 'Wrong part code', wrong: 'Wrong material', unknown: 'Unknown material', both: 'Wrong part code and material' };
const FIELDS = [['Name', 'name'], ['Part Code', 'code'], ['Material', 'material'], ['Target', 'target'], ['Mats (kls)', 'kls']];
// The Plan + Running look (the user, 2026-11-18, on /board): every machine is a gray Plan card with a Running card under
// it (what the MH scanned), so the plan card shows no scan state and there is no "Ready to scan". Since 2026-11-19 the
// Dashboard behind login has the SAME look (option A, the user's choice), so this is always on; only the TV sizes stay on
// /board (CSS under #board[data-all]), and each page remembers its own line (LINE_KEY).
// shortcut: WALL is kept as a name for the shared look; drop the old Dashboard-only branches if they stay unused.
const WALL = true;
const shownScan = (item) => item.scan != null && !WALL;
// A run whose part is not approved for the machine yet: shown in its place, grayed (the user, 2026-11-26)
const WAITING = { pending: 'Waiting for approval', not_approved: 'Not approved' };
let boardData = null;
let selected = ''; // the open line

function el(tag, className, value, parent) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (value !== undefined) node.textContent = value; // textContent only: names come from the database
  if (parent) parent.append(node);
  return node;
}

// Mats the Excel way, as the Plan page writes it (formatKls in planner-machine.js): "65/135" → "65 KGS / 135 KGS".
const formatKls = (v) => String(v).toUpperCase().split('/').map((p) => p.trim()).filter(Boolean)
  .map((p) => p.replace(/^(\d+(?:[.,]\d+)?)\s*(?:KGS?|KLS)?$/, '$1 KGS').replace(/\s+/g, ' '))
  .join(' / ');
const formatTarget = (v) => String(v).toUpperCase().replace(/\d{4,}/g, (n) => n.replace(/\B(?=(\d{3})+$)/g, ' ')).replace(/\s*\/\s*/g, ' / ').replace(/\s+/g, ' ').trim()
  .replace(/^(\d[\d ]*\d|\d)\s*(?:PCS?)?$/, '$1 PCS'); // one number alone: "12 000 PCS"
const fieldValue = (item, key) => (key === 'kls' ? formatKls(item.kls ?? '') : key === 'target' ? formatTarget(item.target ?? '') : item[key]) || '—';

// The scan state of one run as a small dot and a word (option B, the user's choice, 2026-11-16; null = a status-only
// run: nothing to scan). What is wrong is said once, in the red strip under the machine code.
const RUN_SCAN = { ok: 'OK', wrong: 'Wrong', ready: 'Ready to scan' };
function runChip(item, parent) {
  if (!shownScan(item)) return;
  // A wrong run says in full what is wrong (the user's request, 2026-11-16), e.g. "Wrong part code and material".
  const dot = el('span', 'mcard-scan', (item.scan === 'wrong' && WHY[item.why]) || RUN_SCAN[item.scan], parent);
  dot.dataset.scan = item.scan;
  if (item.why) dot.dataset.why = item.why; // red for a wrong part code, orange for a wrong material only
}

// A run's Excel status as text; CRITICAL is white like CONTINUOUS RUNNING, so it gets the red star of the planner's sheet.
function statusText(node, production) {
  if (production.critical ?? production.key === 'critical') el('span', 'mcard-star', '★ ', node).setAttribute('aria-hidden', 'true'); // CRITICAL status or ★ Critical (2026-11-25)
  node.append(production.name);
}

// A click on a machine card (it was an eye button until 2026-11-23; Settings switch "Enlarge a card on click"):
// it opens the card large in a dialog (no ‹ › since 2026-12-09). Works with a tap too.
// The dialog always exists; the Settings switch only makes the cards clickable or not, and it comes with
// every refresh (card_view), so an open TV follows it without a reload (the user, 2026-11-19).
const cardView = el('dialog', 'card-view', undefined, document.body);
let cardViewOn = board.hasAttribute('data-card-view');
let openCode = ''; // the machine shown in the dialog
let opener = null; // the machine card that opened it, to give the focus back
// The warning triangle of the WRONG alert strip (a fixed icon, no data).
const ALERT_ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>';
const BELL_ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>';
{
  cardView.addEventListener('click', (e) => { if (e.target === cardView) cardView.close(); }); // a click on the dark backdrop
  cardView.addEventListener('close', () => { openCode = ''; opener?.focus(); });
}

function openView(code, focusRole) {
  const line = boardData.lines.find((l) => l.machines.some((m) => m.code === code));
  if (!line) { cardView.close(); return; } // the machine left the board
  const machine = line.machines.find((m) => m.code === code);
  openCode = code;
  cardView.textContent = '';
  cardView.setAttribute('aria-label', `Machine ${code}`);
  const bar = el('div', 'card-view-bar', undefined, cardView);
  el('span', 'card-view-pos text-xs text-muted', line.name, bar); // only the line, no ‹ › (the user, 2026-12-09)
  const close = el('button', 'btn btn-outline btn-sm', 'Close', bar); // a text button, not × (the user, 2026-11-23)
  close.type = 'button';
  close.dataset.role = 'close';
  close.addEventListener('click', () => cardView.close());
  renderCard(machine, cardView, false);
  if (WALL) {
    renderRunning(machine, cardView);
    sackList(cardView, machine); // every sack, only here (option A, 2026-11-24)
  }
  if (!cardView.open) cardView.showModal();
  fitText(cardView); // after showModal: a closed dialog has no widths to measure
  alignRows(cardView);
  cardView.querySelector(`[data-role="${focusRole}"]:not(:disabled)`)?.focus();
}

// /board: the rows that are not the same as the plan (the user, 2026-11-18): Name and Code for a wrong part code,
// Material for a wrong or unknown material, all three for both. They get a red ✗ on the Running part.
const BAD_ROWS = { part: ['name', 'code'], wrong: ['material'], unknown: ['material'], both: ['name', 'code', 'material'] };
// The rows of a scan that are not the same: a wrong MOLD (the part is right) marks only the Part Code row, not the Name (2026-11-24)
const badOf = (why, s) => (BAD_ROWS[why] ?? []).filter((k) => !(s?.mold_wrong && k === 'name'));
// /board: a machine runs something that is not the plan. With 2 or more runs, any run whose own last scan is not the same.
// MailJobs::alerts (PHP) uses the same rule for the alert email: change both together.
const wallWrong = (m) => (m.items.length > 1 ? m.items.some((i) => i.run_scan?.why) : m.status === 'wrong');

// /board: the Plan rows get the same ✓ / ✗ as the Running rows under them once that run was scanned (the user,
// 2026-11-19). Returns the rows that are not the same, or null while there is nothing to compare.
function planMarks(m, item, runs) {
  if (!WALL) return null;
  if (runs > 1) return item.run_scan ? badOf(item.run_scan.why, item.run_scan) : null;
  return m.last && m.status !== 'noplan' ? badOf(m.why, m.last) : null;
}
// A mark on the compared rows (Name, Code, Material); Mats gets a ✗ once the sacks pass its max (2026-11-26); blank otherwise.
// "Last shift" under Mats (the user, 2026-12-11): "Running · N pcs" when this part had boxes on this machine in the shift
// before; "Planned · did not run" when it was in that plan but no box came.
function ranRow(fields, item, cmp, m) {
  if (item.ran_before || item.planned_before) {
    el('dt', 'text-xs text-muted', 'Last shift', fields);
    el('span', item.ran_before ? 'ran-chip' : 'ran-chip is-not-run', item.ran_before ? `Running · ${Number(item.ran_before).toLocaleString('en-US')} pcs` : 'Planned · did not run', el('dd', 'text-sm', undefined, fields));
    if (cmp) el('dd', 'run-mark', '', fields);
  }
  if (m?.planned_by?.length) { // "Planned by" under Last shift (the user 2026-12-11): the planners who edited this line in the shift shown (plan_line_edits; per line, not per run)
    el('dt', 'text-xs text-muted', 'Planned by', fields);
    el('dd', 'text-xs planned-by', m.planned_by.join(', '), fields); // small: a note, not plan data (the user 2026-12-11)
    if (cmp) el('dd', 'run-mark', '', fields);
  }
}
function markOrBlank(parent, tag, bad, key, item) {
  if (['name', 'code', 'material'].includes(key)) markRow(parent, tag, bad, key);
  else if (key === 'kls' && overMats(item)) overMark(parent, tag, item);
  else el(tag, 'run-mark', '', parent);
}
// ✓ / ✗ for a row. A material not linked to a resin is ✗ like any other different name (the user, 2026-11-24; it was a
// gray "?" from 2026-11-19).
function markRow(parent, tag, bad, key) {
  mark(parent, tag, bad.includes(key));
}

function renderCard(m, parent, eye = true) {
  const items = m.items.length ? m.items : [{}]; // no plan: one column of dashes
  const card = el('article', 'mcard', undefined, parent);
  // /board: the plan is gray, and RED together with its Running card when what runs is not the plan (the user, 2026-11-18).
  // Elsewhere a WRONG machine keeps its red border (the user tried without it and chose red, 2026-11-16).
  // /board: data-status "wrong" only marks the machine; the block has no red (the user, 2026-11-19: ✓ / ✗ instead).
  card.dataset.status = WALL ? (m.status === 'noplan' ? 'noplan' : wallWrong(m) ? 'wrong' : 'planned') : m.status;
  if (!WALL && m.status === 'wrong' && m.why) card.dataset.why = m.why; // only the material wrong: orange instead of red (the user's rule, 2026-11-16)
  card.dataset.items = String(Math.min(items.length, 4)); // a card is as many grid cells wide as its runs (up to 4) when the screen has room
  const head = el('div', 'mcard-head', m.code, card);
  // Each run's priority as a blue numbered circle beside the machine code, in run order (option B, the user, 2026-11-20)
  for (const p of m.items.map((i) => i.priority).filter(Boolean)) el('span', 'priority-dot', String(p), head).setAttribute('aria-label', `Priority ${p}`);
  // Target and Mats show on every card, Dashboard and /board (Mats since the user, 2026-11-26).
  const shown = FIELDS;

  // Stacked: each item with its own labels. The only layout for one item, and the phone layout.
  const stack = el('div', 'mcard-stack', undefined, card);
  items.forEach((item, index) => {
    const run = el('div', (item.scan === 'wrong' && !WALL ? 'mcard-run is-wrong' : 'mcard-run') + (item.waiting ? ' is-waiting' : ''), undefined, stack);
    if (item.production || (WALL && index === 0)) { // the run's own status, in its Excel color (from app/Config/machine_statuses.php)
      const band = el('div', 'mcard-band', undefined, run);
      // /board: the PLAN tag sits at the left of the status band (option A, the user's choice, 2026-11-19; it was next to the
      // machine code); a run without a status still gets the band row, empty, so the tag has its place.
      if (WALL && index === 0) el('span', 'mcard-tag', 'Plan', band);
      if (item.production) {
        statusText(band, item.production);
        band.style.background = item.production.color;
      } else band.append('\u00a0'); // no status (or no plan at all): only PLAN, no "No plan" text (the user, 2026-11-19)
    }
    if (items.length > 1 || item.waiting) el('p', 'text-xs text-muted', [items.length > 1 ? `Run ${index + 1}` : '', WAITING[item.waiting]].filter(Boolean).join(' · '), run); // items run one after another
    if (!FIELDS.some(([, key]) => item[key])) return; // a run with only a status (NO PRODUCTION): just its colored band
    const cmp = planMarks(m, item, items.length);
    const fields = el('dl', cmp ? 'item-fields mrun-fields' : 'item-fields', undefined, run);
    for (const [label, key] of shown) {
      el('dt', 'text-xs text-muted', label, fields);
      el('dd', 'text-sm', fieldValue(item, key), fields);
      if (cmp) markOrBlank(fields, 'dd', cmp, key, item);
    }
    ranRow(fields, item, cmp, m);
    if (items.length > 1) runChip(item, run);
  });

  // Side by side (wide screens, two or more items): labels once, one column per item, a divider between items.
  if (items.length > 1) {
    card.classList.add('has-wide');
    const wide = el('div', 'mcard-wide', undefined, card);
    wide.style.setProperty('--cols', String(items.length));
    if (WALL || items.some((i) => i.production)) { // a row of colored cells on top, like the Excel's header cells
      el('span', WALL ? 'mcard-label mcard-tag-label' : 'mcard-label', WALL ? 'Plan' : 'Status', wide); // /board: the PLAN tag beside the status cells
      items.forEach((item, index) => {
        const cell = el('span', (index ? 'mcard-cell mcard-split' : 'mcard-cell') + (item.waiting ? ' is-waiting' : ''), item.production ? undefined : WALL ? '' : '—', wide); // no dash on /board
        if (item.production) {
          statusText(cell, item.production);
          cell.classList.add('mcard-statuscell');
          cell.style.background = item.production.color;
        }
      });
    }
    // Under the status row, each run's column has its own labels (Name, Part Code, Material, Target, Mats), like the
    // Running columns (the user, 2026-12-02: "dapat may Name partcode material target at mats din bawat ganun").
    // Run 1 also takes the label column, so the columns stay under their status cells.
    const cols = el('div', 'mcard-wide mrun-cols mplan-cols', undefined, card);
    cols.style.setProperty('--cols', String(items.length));
    items.forEach((item, index) => {
      const col = el('div', 'mrun-col' + (index ? ' mcard-split' : '') + (item.scan === 'wrong' && !WALL ? ' is-wrong' : '') + (item.waiting ? ' is-waiting' : ''), undefined, cols);
      if (!FIELDS.some(([, key]) => item[key])) return; // a run with only a status (NO PRODUCTION): just its colored cell
      const cmp = planMarks(m, item, items.length);
      const fields = el('dl', cmp ? 'item-fields mrun-fields' : 'item-fields', undefined, col);
      for (const [label, key] of shown) {
        el('dt', 'text-xs text-muted', label, fields);
        const dd = el('dd', 'text-sm', fieldValue(item, key), fields);
        if (key === 'name' && item.waiting) el('span', 'mcard-waiting', WAITING[item.waiting], dd);
        if (cmp) markOrBlank(fields, 'dd', cmp, key, item);
      }
      ranRow(fields, item, cmp, m);
      if (shownScan(item)) runChip(item, col); // the scan state of each run, under its own column
    });
  }

  // The red alert strip at the BOTTOM of the card (the user's request, 2026-11-18; it was under the machine code):
  // the wrong run's part name and what is wrong.
  if (m.status === 'wrong' && !WALL) { // /board: what is wrong is on the Running card
    const wrongRun = m.items.find((i) => i.scan === 'wrong');
    const strip = el('div', 'mcard-alert', undefined, card);
    strip.innerHTML = ALERT_ICON;
    el('span', undefined, [wrongRun?.name, WHY[m.why] ?? 'Wrong'].filter(Boolean).join(' · '), strip);
  }
  // The bottom is only the status (the user removed the "not linked" badge and the last scan, 2026-11-13), and none for
  // "Ready to scan": the blue top line and the line's chip already say it.
  // WRONG has its strip on top instead.
  if (m.status === 'ready' || m.status === 'wrong' || WALL) return; // /board: no footer at all (OK is on the Running part; no "No plan" text; the user, 2026-11-19)
  const foot = el('div', 'mcard-foot', undefined, card);
  const row = el('div', 'mcard-foot-row', undefined, foot);
  el('strong', 'mcard-status', m.status === 'noplan' && m.items.length ? 'Nothing to scan' : STATUS[m.status], row);
}

// /board: the Running card under a Plan card = the machine's last scan this shift, what the MH typed and scanned,
// compared with the plan (the user's request, 2026-11-18). Green when it matches; when it does not, the Running card
// and its Plan card are both red and the wrong value is red too, with no "Wrong part code" text (the user, 2026-11-18).
// Dashed when nothing was scanned yet or there is nothing to scan.
function renderRunning(m, parent) {
  const box = el('article', 'mrun', undefined, parent);
  const head = el('div', 'mrun-head', undefined, box);
  const tag = el('span', 'mcard-tag', 'Running', head);
  if (m.items.length > 1) { renderRunColumns(m, box, head); liveDot(tag, box.dataset.result); return; }
  const s = m.last;
  if (m.status === 'noplan' && s?.unchecked) { // scanned with "Scan without a plan" on: shown, but nothing to compare yet
    box.dataset.result = 'none';
    liveDot(tag, 'unchecked');
    const fields = el('dl', 'item-fields mrun-fields', undefined, box);
    for (const [label, , value] of RUN_ROWS) {
      el('dt', 'text-xs text-muted', label, fields);
      el('dd', 'text-sm', value(s), fields);
      el('dd', 'run-mark is-q', '?', fields).setAttribute('aria-label', 'Not checked: no plan');
    }
    produced(fields);
    el('div', 'run-note', undefined, box); // no tag: the legend beside the line's chips says what "?" means (the user, 2026-11-20)
    scannedBy(box, [s], m.items);
    return;
  }
  if (m.status === 'noplan' || !s) {
    box.dataset.result = 'none';
    const item = m.items[0];
    if (item?.unscanned) { // boxes packed, no material: the chip on the Material row only (the user, 2026-12-02: "dun lang sa material")
      const fields = el('dl', 'item-fields mrun-fields', undefined, box);
      for (const [label, key] of RUN_ROWS) {
        el('dt', 'text-xs text-muted', label, fields);
        const dd = el('dd', 'text-sm', boxValue(item, key), fields);
        if (key === 'material') noScanChip(dd);
        if (boxValue(item, key)) mark(fields, 'dd', false); else el('dd', 'run-mark', '', fields);
      }
      el('dt', 'text-xs text-muted', 'Sacks', fields); el('dd', 'text-sm', '', fields); el('dd', 'run-mark', '', fields);
      produced(fields, item);
    } else {

      el('p', 'mrun-empty', m.status === 'noplan' ? '' : 'Not scanned yet', box); // no "Nothing to scan" text (the user, 2026-11-19)
      // boxes can be packed before the MH scans here: show the count anyway (the user, 2026-11-24); a part running with no box yet too
      if (item?.produced != null || item?.no_output) produced(el('dl', 'item-fields mrun-fields', undefined, box), item);
    }
    if (m.status !== 'noplan') { diffNote(box, []); scannedBy(box, [null], m.items); }
    return;
  }
  box.dataset.result = m.why ? 'wrong' : 'ok';
  liveDot(tag, box.dataset.result);
  const bad = badOf(m.why, m.last);
  const fields = el('dl', 'item-fields mrun-fields', undefined, box);
  // Each row with a green ✓ (the same as the plan) or a red ✗ (not the same), no colored card (the user, 2026-11-19);
  // the wrong value itself is red. Name = the typed part's name, Code = the typed part code, Material = the sack scanned.
  for (const [label, key, value] of RUN_ROWS) {
    el('dt', 'text-xs text-muted', label, fields);
    const wait = boxWait(m.items[0], key, bad);
    const dd = el('dd', bad.includes(key) ? 'text-sm is-bad' : 'text-sm', wait ? '' : value(s), fields);
    if (key === 'material') sackType(dd, s.sack);
    if (wait) hourglass(fields, 'dd');
    else markRow(fields, 'dd', bad, key);
  }
  sacksRow(fields, m.items[0], s, { code: m.code });
  produced(fields, m.items[0]);
  diffNote(box, [[m.items[0] ?? {}, s, bad, '']]);
  // The part that runs is not registered for this machine (part_machine_approvals; the user, 2026-11-19).
  // The part that runs is not registered for this machine (part_machine_approvals, or approved in Settings -> Approvals):
  // "Not registered", also while its request waits (the user, 2026-11-19).
  if (s.approved === false) notRegistered(box, '', s.pending); // the user's wording, 2026-11-19
  scannedBy(box, [s], m.items);
}

// A pulsing dot before "RUNNING" once something runs on the machine (the user, 2026-11-19): green = the same as the plan,
// red = not the same; none while nothing was scanned. The pulse stops with "reduce motion".
function liveDot(tag, result) {
  if (result !== 'ok' && result !== 'wrong' && result !== 'unchecked') return; // unchecked: gray, scanned without a plan
  const dot = document.createElement('span');
  dot.className = 'run-dot';
  dot.dataset.result = result;
  dot.setAttribute('aria-hidden', 'true');
  tag.prepend(dot);
}

// An item not registered for the machine: ONLY a warning icon, no words (the user, 2026-11-19); the text shows on hover
// (tooltip) and is read by screen readers: "Item not registered", plus "waiting for approval" while its request waits
// in Settings -> Approvals.
function notRegistered(box, prefix, pending) {
  const text = `${prefix}Item not registered${pending ? ' · waiting for approval' : ''}`;
  const tag = el('span', 'run-note-tag is-icon', undefined, box.querySelector('.run-note'));
  tag.innerHTML = ALERT_ICON; // the warning triangle, a fixed icon, no data
  tag.title = text;
  tag.setAttribute('role', 'img');
  tag.setAttribute('aria-label', text);
}

// The Running rows: label, the plan field they are compared with, and the scanned value.
// Total Produced: the pieces in the boxes packed this shift for the run's part (box_scans, the user 2026-11-24);
// "—" in gray while no box was packed. No ✓ / ✗: it is a count, not a check.
const pcs = (n) => (n == null ? '—' : `${Number(n).toLocaleString('en-US')} pcs`);
// Many sacks a shift (option A, the user 2026-11-24): the card says "3 sacks · 75 kg · last 13:40"; the modal lists them.
const kgText = (n) => `${Math.round(n * 100) / 100} kg`;
// Only sacks of the run's own material count (Sacks, ✗, Over Kg): a "Do not load" sack was not loaded (finding #1, the user 2026-12-02); the modal still lists every sack.
const loaded = (sacks) => (sacks ?? []).filter((s) => s.same);
function sacksText(all) {
  const sacks = loaded(all);
  if (!sacks?.length) return '';
  const kg = sacks.reduce((sum, s) => sum + (s.kg ?? 0), 0);
  return `${sacks.length} ${sacks.length === 1 ? 'sack' : 'sacks'} · ${kgText(kg)} · last ${sacks[sacks.length - 1].time}`;
}
// The max kg of the run's Mats: "65 KGS / 135 KGS" = plan 65, max 135; one number alone is the max (the user, 2026-11-26).
function matsMax(kls) {
  const nums = String(kls ?? '').match(/\d+(\.\d+)?/g);
  return nums ? Number(nums[nums.length - 1]) : null;
}
// ✗ on Sacks once the kg loaded passes the Mats max (the user, 2026-11-26: "Mag X narin yan kapag yung sacks is sobra ang KGS").
// Switched OFF (the user, 2026-12-08: "tanggalin mona yung warning sa sacks"): no red Sacks and no ✗ on Sacks or Mats.
// Delete the next line to bring them back.
function overMats(item) {
  return false;
  const max = matsMax(item?.kls);
  return max != null && loaded(item?.sacks).reduce((sum, s) => sum + (s.kg ?? 0), 0) > max;
}
function overMark(parent, tag, item) {
  el(tag, 'run-mark is-x', '✗', parent).setAttribute('aria-label', `More than the Mats max (${matsMax(item.kls)} kg)`);
}
function sacksRow(fields, item, scan, ctx = {}) {
  const have = loaded(item?.sacks).length;
  const over = have && overMats(item);
  el('dt', 'text-xs text-muted', 'Sacks', fields);
  // this shift's sacks: "3 sacks · 69.4 kg · last 13:40"; none: empty, so every Running part has the same rows (2026-12-02),
  // or when the material in the machine was loaded (the user, 2026-12-09)
  const dd = el('dd', over ? 'text-sm is-bad' : 'text-sm', have ? sacksText(item.sacks) : scan?.carried ? `Loaded ${scan.carried}` : '', fields);
  if (have || scan?.carried) { // a tap opens the list of the sacks put in (an iPhone-style modal, the user 2026-12-09)
    dd.classList.add('sacks-open');
    dd.tabIndex = 0;
    dd.setAttribute('role', 'button');
    dd.setAttribute('aria-label', `Show the sacks of ${ctx.code ?? 'this machine'}`);
    const open = (e) => { e.stopPropagation(); showSacks(ctx, item, scan); };
    dd.addEventListener('click', open);
    dd.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(e); } });
  }
  if (over) overMark(fields, 'dd', item);
  else el('dd', 'run-mark', '', fields);
}
// The sacks put in, in a small iPhone-style modal (fades and scales ease-in-out): every sack of this shift (time, number, kg,
// type), or the one loaded earlier that is still in the machine. OK, Esc or a tap outside closes it.
function showSacks(ctx, item, scan) {
  let box = document.querySelector('#sacks_dialog');
  if (!box) {
    box = el('dialog', 'ios-alert is-wide', undefined, document.body);
    box.id = 'sacks_dialog';
    box.addEventListener('click', (e) => { if (e.target === box) closeSacks(); });
    box.addEventListener('cancel', (e) => { e.preventDefault(); closeSacks(); });
  }
  box.textContent = '';
  const body = el('div', 'ios-alert-body', undefined, box);
  el('h2', undefined, `${ctx.code ?? ''}${ctx.run ? ` · ${ctx.run}` : ''} · Sacks`, body);
  // how long the material has been in the machine (the user, 2026-12-09), counted in calendar days from the load
  if (!loaded(item?.sacks).length && scan?.carried_ts) {
    const days = Math.round((new Date().setHours(0, 0, 0, 0) - new Date(scan.carried_ts * 1000).setHours(0, 0, 0, 0)) / 86400000);
    el('p', 'sacks-days', days < 1 ? 'In the machine since today' : `In the machine for ${days} ${days === 1 ? 'day' : 'days'}`, body);
  }
  const rows = loaded(item?.sacks).length ? [...item.sacks].filter((s) => s.same).reverse().map((s) => [s.time, s.no ?? '—', s.kg == null ? '—' : kgText(s.kg), s.type])
    : [[scan?.carried, '—', '—', scan?.sack]];
  // how many were put in (the user, 2026-12-09); a material loaded earlier: only its last load is known
  el('p', 'sacks-count', loaded(item?.sacks).length ? sacksText(item.sacks).replace(/ · last .*$/, '') : '1 sack · loaded earlier, still in the machine', body);
  const table = el('table', 'sack-table', undefined, body);
  const head = el('tr', undefined, undefined, el('thead', undefined, undefined, table));
  ['Time', 'Sack no.', 'kg', 'Type'].forEach((t) => el('th', undefined, t, head));
  const tbody = el('tbody', undefined, undefined, table);
  for (const [time, no, kg, type] of rows) {
    const tr = el('tr', undefined, undefined, tbody);
    el('td', undefined, time ?? '—', tr); el('td', undefined, no, tr); el('td', undefined, kg, tr);
    sackType(el('td', undefined, undefined, tr), type);
  }
  const actions = el('div', 'ios-alert-actions is-single', undefined, box);
  const ok = el('button', undefined, 'OK', actions);
  ok.type = 'button';
  ok.addEventListener('click', closeSacks);
  box.showModal();
  requestAnimationFrame(() => box.classList.add('is-open'));
  ok.focus();
}
function closeSacks() {
  const box = document.querySelector('#sacks_dialog');
  if (!box?.open) return;
  box.classList.remove('is-open');
  setTimeout(() => box.close(), matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 220);
}
// The modal (a click on the machine): every sack of each run, newest first: time, sack number, kg, type, ✓ / ✗.
function sackList(parent, m) {
  const runs = m.items.filter((item) => item.sacks?.length);
  if (!runs.length) return;
  const box = el('section', 'sack-list', undefined, parent);
  el('h3', 'sack-list-title', 'Sacks this shift', box);
  runs.forEach((item) => {
    if (m.items.length > 1) el('p', 'sack-list-run text-xs text-muted', `Run ${m.items.indexOf(item) + 1} · ${item.name}`, box);
    const table = el('table', 'sack-table', undefined, box);
    const head = el('tr', undefined, undefined, el('thead', undefined, undefined, table));
    ['Time', 'Sack no.', 'kg', 'Type', ''].forEach((t) => el('th', undefined, t, head));
    const body = el('tbody', undefined, undefined, table);
    [...item.sacks].reverse().forEach((s) => {
      const tr = el('tr', undefined, undefined, body);
      el('td', undefined, s.time, tr);
      el('td', undefined, s.no ?? '—', tr);
      el('td', undefined, s.kg == null ? '—' : kgText(s.kg), tr);
      sackType(el('td', undefined, undefined, tr), s.type);
      mark(el('td', undefined, undefined, tr), 'span', !s.same);
    });
  });
}
function produced(fields, item) {
  el('dt', 'text-xs text-muted', 'Total Produced', fields);
  if (item?.produced == null) { // no box yet: an empty value and the hourglass in the mark column
    const dd = el('dd', 'text-sm prod-row', '', fields);
    if (item?.no_output) noOutputChip(dd, item);
    hourglass(fields, 'dd');
    return;
  }
  producedValue(el('dd', 'text-sm prod-row', undefined, fields), item);
  el('dd', 'run-mark', '', fields);
}
// Running with no box yet (machine_item_history.is_no_output, the user 2026-12-11): the first box of the part takes long.
function noOutputChip(parent, item) {
  const chip = el('span', 'ran-chip no-output', 'Running · no output yet', parent);
  chip.title = `On the machine since ${String(item.no_output).slice(11, 16)}; no box packed yet`;
}
// The Target in pieces (the user, 2026-11-24): "25 000 / CONT" = 25,000 then continue past it; "25 000 / 100 000" =
// at least 25,000, up to 100,000; one number = that target. null for kilos or no number.
// @returns {{goal:number, max:number|null, cont:boolean}|null}
function targetPcs(target) {
  if (!target || /KG/i.test(target)) return null;
  const [first, second = ''] = String(target).split('/');
  const num = (s) => Number((s.match(/\d[\d\s,]*/)?.[0] ?? '').replace(/\D/g, ''));
  const goal = num(first);
  const max = num(second);
  return goal > 0 ? { goal, max: max > goal ? max : null, cont: /CONT/i.test(second) } : null;
}
// The runs of a machine whose Total Produced passed the max of a range Target ("25 000 / 100 000"), with their index.
const overMaxRuns = (m) => m.items.map((item, i) => [item, i]).filter(([item]) => {
  const t = targetPcs(item.target);
  return t?.max && item.produced > t.max;
});
// Option A (the user, 2026-11-24): "3,000 pcs   12% of 25,000", a blue bar (green once the target is reached);
// no "Last box" line (removed by the user the same day). CONT past the target: a full green bar, "Target reached · continue". A range: the bar runs to the
// max with a mark at the target. No Target: no bar.
function producedValue(parent, item) {
  const n = item?.produced;
  const top = el('span', 'prod-top', undefined, parent);
  el('span', 'prod-pcs', pcs(n), top);
  if (n == null) return;
  const t = targetPcs(item.target);
  if (t) {
    const reached = n >= t.goal;
    const over = t.max && n > t.max; // past the max of a range: amber, and an alert (option 3, the user 2026-11-24)
    const scale = t.max ?? t.goal;
    const pct = Math.round((n / scale) * 100);
    // CONT says so before the target too: "12% of 25,000 · continues" (the user, 2026-11-24)
    const label = over ? `Over produced by ${(n - t.max).toLocaleString('en-US')}` : reached && t.cont ? 'Target reached · continue' : `${pct}% of ${scale.toLocaleString('en-US')}${t.cont ? ' · continues' : ''}`;
    const tone = over ? ' is-over' : reached ? ' is-done' : '';
    el('span', 'prod-pct' + tone, label, top);
    const bar = el('span', 'prod-bar', undefined, parent);
    bar.setAttribute('role', 'progressbar');
    bar.setAttribute('aria-valuenow', String(pct));
    bar.setAttribute('aria-label', `Total Produced against Target ${scale.toLocaleString('en-US')}`);
    el('span', 'prod-fill' + tone, undefined, bar).style.width = `${Math.min(pct, 100)}%`;
    if (t.max) el('span', 'prod-tick', undefined, bar).style.left = `${(t.goal / t.max) * 100}%`; // the minimum of a range
  }
}
// Option C (the user, 2026-12-01): the Scanner takes the running part and mold from the machine's boxes (box_scans), so
// until the run's part has a box this shift, Running's Name, Part Code and Total Produced say "Waiting…" (gray, no ✓).
// A wrong part (bad) still shows itself.
// Shown as an hourglass in the ✓ / ✗ column, level with the marks (option A, the user 2026-12-01: an icon, not the word).
const boxWait = (item, key, bad) => (key === 'name' || key === 'code') && item?.produced == null && !bad.includes(key);
const HOURGLASS = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 22h14M5 2h14M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"/></svg>';
function hourglass(parent, tag) {
  const node = el(tag, 'run-mark is-wait', undefined, parent);
  node.innerHTML = HOURGLASS; // a fixed icon, no data
  node.title = 'Waiting for the first box';
  node.setAttribute('role', 'img');
  node.setAttribute('aria-label', 'Waiting for the first box');
  return node;
}
const RUN_ROWS = [['Name', 'name', (x) => x.part_name ?? (x.part ? 'Not in the parts list' : '—')], ['Part Code', 'code', (x) => (x.part ? `${x.part}${x.mold && !/^0+$/.test(x.mold) ? ` #${x.mold}` : ''}` : '—')], ['Material', 'material', (x) => x.name ?? `Unknown material${x.id ? ` (ID ${x.id})` : ''}`]];
// The sack's type letter from its QR (215|25.00|V|0033) as a badge after the scanned Material; an unknown letter shows as is.
// Each type has its own badge color (the user, 2026-11-24): Virgin blue, Mixed amber, Recycled green, other gray.
const SACK_TYPES = { V: ['Virgin', 'badge-info'], M: ['Mixed', 'badge-warning'], R: ['Recycled', 'badge-success'] };
function sackType(node, letter) {
  if (!letter) return;
  const [text, color] = SACK_TYPES[letter.toUpperCase()] ?? [letter, 'text-muted'];
  el('span', `badge sack-type ${color}`, text, node);
}
function mark(parent, tag, bad) {
  const node = el(tag, bad ? 'run-mark is-x' : 'run-mark is-ok', bad ? '✗' : '✓', parent);
  node.setAttribute('aria-label', bad ? 'Different from plan' : 'Same as plan');
  return node;
}
// 2 or more runs: the Running part has one column per run, right under that run's column of the Plan, each with that
// run's own last scan (the user: "pantay", 2026-11-18), each row with its ✓ or ✗.
function renderRunColumns(m, box, head) {
  const scans = m.items.map((i) => i.run_scan);
  box.dataset.result = scans.some((x) => x?.why) ? 'wrong' : scans.some(Boolean) ? 'ok' : 'none'; // something runs once any run was scanned
  el('span', 'mrun-time', `${m.progress.done} of ${m.progress.total} runs done`, head);
  // Nothing yet for any run (no scan, no box, no material in the machine): one "Not scanned yet" for the whole Running part,
  // like a one-run card (option B, the user 2026-12-11: "bakit may dalawang version"). Columns come back once a run has something.
  if (m.items.every((i) => !i.run_scan && i.produced == null && !i.no_output && !i.in_machine && !i.unscanned && !(i.sacks ?? []).length)) {
    el('p', 'mrun-empty', 'Not scanned yet', box);
    diffNote(box, []);
    scannedBy(box, [null], m.items);
    return;
  }
  // Each run column is the one-run card in small, with its own labels, Sacks, Total Produced, MH and IT Operator
  // (the user, 2026-12-02: "meron ding Name, Part Code, Material, Sacks, Total Produced bawat isa"). Run 1 also takes
  // the Plan's label column, so Run 2, 3 ... stay under their own Plan columns.
  const cols = el('div', 'mcard-wide mrun-wide mrun-cols', undefined, box);
  cols.style.setProperty('--cols', String(m.items.length));
  m.items.forEach((item, index) => {
    const s = item.run_scan;
    const col = el('div', index ? 'mrun-col mcard-split' : 'mrun-col', undefined, cols);
    const fields = el('dl', 'item-fields mrun-fields', undefined, col);
    const bad = badOf(s?.why, s);
    for (const [label, key, value] of RUN_ROWS) {
      el('dt', 'text-xs text-muted', label, fields);
      const wait = s && boxWait(item, key, bad);
      const dd = el('dd', bad.includes(key) ? 'text-sm is-bad' : 'text-sm', s && !wait ? value(s) : '', fields);
      if (key === 'name' && !s && item.produced == null && item.scan != null) dd.textContent = 'Not scanned yet';
      if (!s && boxValue(item, key)) dd.textContent = boxValue(item, key);
      if (key === 'material' && !s && item.in_machine) { // the machine's material on a waiting run: muted, no mark (the user, 2026-12-09)
        dd.classList.add('is-ahead');
        dd.title = 'In the machine now; this run has not started';
        dd.textContent = item.in_machine.name ?? 'Unknown material';
        sackType(dd, item.in_machine.sack);
      }
      if (key === 'material' && !s && item.unscanned) noScanChip(dd); // the chip on the Material row only (the user, 2026-12-02)
      if (key === 'material' && s) sackType(dd, s.sack);
      if (wait) hourglass(fields, 'dd');
      else if (s) markRow(fields, 'dd', bad, key); // a ✓ or ✗ only on a run that was scanned
      else if (boxValue(item, key)) mark(fields, 'dd', false);
      else el('dd', 'run-mark', '', fields);
    }
    // A run carrying the machine's material shows the machine's loaded sacks of this shift (the user, 2026-12-02: "Sacks ng
    // machine sa bawat run"), with no ✗ for Mats: they were loaded for another run.
    const machineSacks = s?.carried && !loaded(item.sacks).length ? m.items.flatMap((x) => x.sacks ?? []).sort((a, b) => String(a.at).localeCompare(String(b.at))) : [];
    if (loaded(item.sacks).length) sacksRow(fields, item, s, { code: m.code, run: `Run ${index + 1}` });
    else if (loaded(machineSacks).length) sacksRow(fields, { sacks: machineSacks }, s, { code: m.code, run: `Run ${index + 1}` }); // the machine's sacks of this shift, loaded for another run
    else sacksRow(fields, item, s, { code: m.code, run: `Run ${index + 1}` }); // empty, or "Loaded Dec 9, 06:04" for the material carried in the machine
    if (s || item.produced != null || item.no_output) produced(fields, item); // the hourglass only once scanned; boxes also before the scan (the user, 2026-11-24)
    else { el('dt', 'text-xs text-muted', 'Total Produced', fields); el('dd', 'text-sm prod-row', '', fields); el('dd', 'run-mark', '', fields); }
    diffNote(col, [[item, s, bad, '']]); // "Different from plan" in its own run column, always there (the user, 2026-12-02)
    scannedBy(col, [s], [item]);
  });
  m.items.forEach((item, i) => { if (item.run_scan?.approved === false) notRegistered(box, `Run ${i + 1} · `, item.run_scan.pending); });
}


// Who scanned, at the bottom of the Running part (the user, 2026-11-20); with 2+ runs one block per run column.
function scannedBy(box, scans, items = []) {
  const named = scans.map((x, i) => [i, x?.by]).filter(([, by]) => by);
  // its own row with a line above: "MH" (the material handler who scanned the sack; was "Scanned by", the user 2026-12-01)
  // on the left, the name on the right, no icon (option A, the user, 2026-11-20). On every planned card, the hourglass
  // while no sack was scanned (the user, 2026-12-02: "bawat card is may ganun").
  const row = el('div', 'mrun-by', undefined, box);
  el('span', 'mrun-by-label', 'MH', row);
  if (named.length) el('span', 'mrun-by-name', named[0][1], row);
  else hourglass(row, 'span');
  // Under it the IT Operator: who scanned the newest box (box_scans.scanned_by, the user 2026-12-01); the hourglass while no box.
  // The name comes from production_monitoring.users (ScanService::boxUsers, 2026-12-02); "ID 13" when the id has no user.
  const ops = items.map((item, i) => [i, item?.box_by ?? null]).filter(([, by]) => by);
  const op = el('div', 'mrun-by mrun-op', undefined, box);
  el('span', 'mrun-by-label', 'IT Operator', op);
  if (ops.length) el('span', 'mrun-by-name', ops[0][1], op);
  else hourglass(op, 'span');
}

// The note at the bottom of the Running part when it is not the same as the plan, written by the board from the plan and
// the scan only, never by a person (the user, 2026-11-19: it is not "wrong", only not the same): small tags of what
// differs (option F, the user's choice, 2026-11-19), "≠ Material", "Run 2 · ≠ Code"; the values are in the rows above.
function diffNote(box, runs) {
  const tags = runs.flatMap(([, s, bad, prefix]) => RUN_ROWS.filter(([, key]) => bad.includes(key)).map(([label, key]) => `${prefix}≠ ${key === 'code' && s?.mold_wrong ? 'Mold' : label}`));
  const note = el('div', 'run-note', undefined, box);
  // Always there, the title too, so every Running part has the same rows (the user, 2026-12-02: "wag na tanggalin para
  // pantay pantay ang design"); "—" when nothing differs.
  el('span', 'run-note-title', 'Different from plan', note); // one word for it in the whole app (the user, 2026-11-23)
  if (!tags.length) { el('span', 'run-note-none', '—', note); return; }
  tags.forEach((text) => el('span', 'run-note-tag', text, note));
}

function countsOf(line) {
  const count = { ready: 0, ok: 0, wrong: 0, noplan: 0, nothing: 0 };
  line.machines.forEach((m) => {
    // A machine with only a status (NO PRODUCTION, ...) HAS a plan, just nothing to scan (the user, 2026-11-17): not "No plan".
    count[m.status === 'noplan' && m.items.length ? 'nothing' : m.status] += 1;
    // A WRONG machine with another run still waiting also counts as Ready to scan (the user's request, 2026-11-16),
    // so the chips can add up to more than the machines.
    if (m.status === 'wrong' && m.items.some((i) => i.scan === 'ready')) count.ready += 1;
  });
  if (WALL) count.wrong = line.machines.filter(wallWrong).length; // /board: per run, as its cards show
  return count;
}

// The badge on a line's tab: red = how many are WRONG, blue = how many are ready to scan, green OK = everything is scanned and right.
function badgeOf(count) {
  if (count.wrong) return { text: String(count.wrong), tone: 'danger' };
  if (count.ready) return WALL ? null : { text: String(count.ready), tone: 'accent' }; // /board has no Ready to scan
  if (count.ok && !count.noplan) return { text: 'OK', tone: 'success' };
  return null;
}

function renderLine(line) {
  const section = el('div', 'board-line', undefined, boardLines);
  section.dataset.line = line.name;
  const head = section;
  if (ALL_LINES) { // no tab says which line it is; the machine count sits in the same band (the user, 2026-12-09)
    const title = el('h2', 'board-line-name', line.name, head);
    if (!DIFF) el('span', 'board-line-count', `${line.machines.length} ${line.machines.length === 1 ? 'machine' : 'machines'}`, title);
  }
  const count = countsOf(line);
  const totals = el('div', 'board-sum', undefined, DIFF ? undefined : head); // the line in four colored numbers (the Different page has its own line boxes)
  if (WALL) { // /board: only how many machines the line has, no OK / WRONG / No plan (the user, 2026-11-18)
    const tile = el('div', 'board-sum-tile', undefined, totals);
    el('b', undefined, String(line.machines.length), tile);
    el('span', undefined, line.machines.length === 1 ? 'machine' : 'machines', tile);
    { // how many machines run something that is not the plan (option B, the user's choice, 2026-11-18); always shown,
      // gray "0 not matching" when none, red when some (the user, 2026-11-18)
      const bad = el('div', 'board-sum-tile', undefined, totals);
      if (count.wrong) bad.dataset.status = 'wrong';
      el('b', undefined, String(count.wrong), bad);
      el('span', undefined, 'different from plan', bad);
    }
  }
  for (const key of WALL ? [] : ['ready', 'ok', 'wrong', 'noplan']) {
    const tile = el('div', 'board-sum-tile', undefined, totals);
    tile.dataset.status = key;
    el('b', undefined, String(count[key]), tile);
    el('span', undefined, STATUS[key], tile);
    // Machines with only a status (NO PRODUCTION, ...) are told inside the Ready to scan chip, "· 1 No prod" (the user, 2026-11-17).
    if (key === 'ready' && count.nothing) {
      const names = {};
      line.machines.filter((m) => m.status === 'noplan' && m.items.length).forEach((m) => {
        const p = m.items[0].production;
        const name = !p || p.key === 'no_production' ? 'No prod' : p.name;
        names[name] = (names[name] ?? 0) + 1;
      });
      el('span', 'board-sum-why', Object.entries(names).map(([name, n]) => `· ${n} ${name}`).join(' '), tile);
    }
    if (key === 'wrong' && count.wrong) { // what is wrong, inside the same chip (option A, the user's choice, 2026-11-16)
      const of = (whys) => line.machines.filter((m) => m.status === 'wrong' && whys.includes(m.why)).length;
      const parts = [['Part code', of(['part', 'both'])], ['Material', of(['wrong', 'unknown', 'both'])]].filter(([, n]) => n);
      if (parts.length) el('span', 'board-sum-why', parts.map(([label, n]) => `· ${label} ${n}`).join(' '), tile);
    }
  }
  const over = 0; // the "over produced" tile is off with the Over produced alert (the user 2026-12-03); was line.machines.filter((m) => overMaxRuns(m).length).length
  if (over) { // machines past the max of a range Target, amber, only when some (option 3, the user 2026-11-24)
    const tile = el('div', 'board-sum-tile', undefined, totals);
    tile.dataset.status = 'over';
    el('b', undefined, String(over), tile);
    el('span', undefined, 'over produced', tile);
  }
  const grid = el('div', 'mcards', undefined, section);
  line.machines.forEach((m) => {
    if (!WALL) { renderCard(m, grid); return; }
    const pair = el('div', 'mpair', undefined, grid); // /board: the Plan card with its Running card right under it
    pair.dataset.items = String(Math.min(m.items.length || 1, 4)); // the pair is as wide as the plan card
    renderCard(m, pair);
    renderRunning(m, pair);
    if (isSame(m)) pair.dataset.same = ''; // Plan and Running match: a green border (the user, 2026-12-09)
    if (cardViewOn) clickToView(pair, m.code);
  });
}

// A click on the machine (Plan + Running) opens it large; it replaced the eye button (the user, 2026-11-23). A click
// that ends a text selection does not, so a part code can still be copied. Keyboard: Tab to it, Enter or Space.
function clickToView(pair, code) {
  pair.classList.add('is-clickable');
  pair.dataset.code = code;
  pair.tabIndex = 0;
  pair.setAttribute('role', 'button');
  pair.setAttribute('aria-label', `View ${code}`);
  const open = () => { opener = pair; openView(code, 'close'); };
  pair.addEventListener('click', () => { if (!String(window.getSelection() ?? '')) open(); });
  pair.addEventListener('keydown', (e) => {
    if (e.target === pair && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); open(); }
  });
}

// Every machine that runs something that is not the same as the plan, newest scan first (the alerts, the user, 2026-11-20).
// key changes with a new scan, so an alert closed with OK comes back only for a new "not same".
// What each kind of "not same" is called in the alert popup / bell (tags) and by the voice (the user's list, 2026-11-23).
const ALERT_WORDS = {
  part: [['≠ Part Code'], 'Part Code mismatch'], // the short spoken words, option B (the user, 2026-11-23)
  wrong: [['≠ Material'], 'Material mismatch'],
  unknown: [['Material not in the list'], 'Material not listed'],
  both: [['≠ Part Code', '≠ Material'], 'Part Code and Material mismatch'],
};
function notSameList() {
  if (boardData.live === false) return []; // a past shift is history, not an alert
  return boardData.lines.flatMap((line) => line.machines.filter(wallWrong).map((m) => {
    const runs = m.items.length > 1
      ? m.items.map((item, i) => [item.run_scan, `Run ${i + 1} · `, item]).filter(([s]) => s?.why)
      : [[m.last, '', m.items[0] ?? {}]];
    // The popup's rows: what the plan says next to what was scanned, the different one in red (option B, the user, 2026-11-23)
    const rows = runs.flatMap(([s, prefix, item]) => {
      const bad = badOf(m.items.length > 1 ? s.why : m.why, s);
      return [[s?.mold_wrong ? 'Mold' : 'Part Code', 'code', item.code, RUN_ROWS[1][2](s)], ['Material', 'material', item.material, RUN_ROWS[2][2](s)]]
        .map(([label, key, plan, scan]) => ({ label: prefix + label, plan: plan || '—', scan, bad: bad.includes(key) }));
    });
    // a wrong mold with the right part: "≠ Mold" and "Mold mismatch" (the user, 2026-11-24)
    const moldWords = ([t, v]) => [t.map((x) => x.replace('Part Code', 'Mold')), v.replace('Part Code', 'Mold')];
    const words = runs.map(([s, prefix]) => { const w = ALERT_WORDS[m.items.length > 1 ? s.why : m.why] ?? ALERT_WORDS.wrong; return [prefix, s?.mold_wrong ? moldWords(w) : w]; });
    const tags = words.flatMap(([prefix, [t]]) => t.map((x) => prefix + x));
    const said = words.map(([prefix, [, v]]) => (prefix ? `${prefix.replace(' · ', ', ').toLowerCase()}${v}` : v)).join('. ');
    const by = [...new Set(runs.map(([s]) => s?.by).filter(Boolean))].join(', ');
    const time = runs.map(([s]) => s?.time ?? '').sort().pop();
    return { code: m.code, line: line.name, tags, said, rows, by, time, test: (boardData.silent ?? []).includes(m.code), key: `${m.code}|${runs.map(([s]) => [s?.part, s?.id, s?.time].join('/')).join(',')}` };
  })).concat(noScanList()).sort((a, b) => (b.time > a.time ? 1 : b.time < a.time ? -1 : 0));
// Over produced (overMaxList) and Over Kg (overMatsList) alerts are switched off for now (the user 2026-12-03: "tanggalin muna"); add them back to the concat above to restore.
}
// Over produced (option 3, the user 2026-11-24): an amber alert, once per run and shift (the key holds the run and its max,
// so OK keeps it closed while the count keeps going up). The horn plays first like every alert (the user, 2026-11-25: "Horn lahat").
function overMaxList() {
  return boardData.lines.flatMap((line) => line.machines.flatMap((m) => {
    const runs = overMaxRuns(m);
    if (!runs.length) return [];
    const many = m.items.length > 1;
    const rows = runs.map(([item, i]) => ({
      label: `${many ? `Run ${i + 1} · ` : ''}${item.code ?? 'Part'}`,
      plan: `${targetPcs(item.target).max.toLocaleString('en-US')} pcs`,
      scan: pcs(item.produced),
      bad: true,
    }));
    const time = runs.map(([item]) => item.last_box ?? '').sort().pop();
    // the voice says by how much (the user, 2026-11-24): "Over produced by 1,200 pieces"; "Run 2, over produced by …" with 2+ runs
    const said = runs.map(([item, i]) => `${many ? `Run ${i + 1}, over` : 'Over'} produced by ${(item.produced - targetPcs(item.target).max).toLocaleString('en-US')} pieces`).join('. ');
    return [{ kind: 'over', code: m.code, line: line.name, tags: ['Over produced'], said, rows, cols: ['', 'Max', 'Produced'], byLabel: 'Last box', by: '', time, test: false,
      key: `${m.code}|over|${boardData.shift}|${runs.map(([item, i]) => `${i}/${item.target}`).join(',')}` }];
  }));
}

// Boxes packed but no scan of the run (ScanService: item.unscanned; option B, the user 2026-11-25): an amber chip on the card
// in place of "Not scanned yet", and an amber alert with the horn and the voice, once per run and shift.
// A run with boxes but no scan: its Name and Part Code are known from the boxes (box_scans is counted per the run's part),
// so they show with a ✓ (the user, 2026-12-02: "kapag may Total Produced matik may Name and Part Code nayan").
const boxValue = (item, key) => (item?.produced != null && (key === 'name' || key === 'code') ? (key === 'name' ? item.name : item.code) ?? '' : '');
function noScanChip(parent) {
  el('span', 'badge badge-warning noscan-chip', '⚠ No material scanned', parent);
}
function noScanList() {
  return boardData.lines.flatMap((line) => line.machines.flatMap((m) => {
    const runs = m.items.map((item, i) => [item, i]).filter(([item]) => item.unscanned);
    if (!runs.length) return [];
    const many = m.items.length > 1;
    const rows = runs.map(([item, i]) => ({ label: `${many ? `Run ${i + 1} · ` : ''}${item.code ?? 'Part'}`, plan: pcs(item.produced), scan: 'No material', bad: true }));
    const said = runs.map(([, i]) => `${many ? `Run ${i + 1}, running` : 'Running'} with no material scanned`).join('. ');
    const time = runs.map(([item]) => item.last_box ?? '').sort().pop();
    return [{ kind: 'noscan', code: m.code, line: line.name, tags: ['No material scanned'], said, rows, cols: ['', 'Produced', 'Scan'], byLabel: 'Last box', by: '', time, test: false,
      key: `${m.code}|noscan|${boardData.shift}|${runs.map(([item, i]) => `${i}/${item.code}`).join(',')}` }];
  }));
}
// Sacks past the Mats max (the user, 2026-11-26: "Dapat may alert narin yan"): a red alert with the horn and the voice, once
// per run and shift (the key holds the run and its Mats, so OK keeps it closed while more sacks come).
function overMatsList() {
  if (boardData.live === false) return [];
  return boardData.lines.flatMap((line) => line.machines.flatMap((m) => {
    const runs = m.items.map((item, i) => [item, i]).filter(([item]) => overMats(item));
    if (!runs.length) return [];
    const many = m.items.length > 1;
    const kgOf = (item) => loaded(item.sacks).reduce((sum, s) => sum + (s.kg ?? 0), 0);
    const rows = runs.map(([item, i]) => ({ label: `${many ? `Run ${i + 1} · ` : ''}${item.code ?? 'Part'}`, plan: `${matsMax(item.kls)} kg`, scan: kgText(kgOf(item)), bad: true }));
    const said = runs.map(([item, i]) => `${many ? `Run ${i + 1}, material` : 'Material'} over by ${Math.round(kgOf(item) - matsMax(item.kls))} kilos`).join('. ');
    const time = runs.map(([item]) => loaded(item.sacks).pop()?.time ?? '').sort().pop();
    return [{ kind: 'mats', code: m.code, line: line.name, tags: ['Over Kg'], said, rows, cols: ['', 'Max', 'Loaded'], byLabel: 'Last sack', by: '', time, test: (boardData.silent ?? []).includes(m.code),
      key: `${m.code}|mats|${boardData.shift}|${runs.map(([item, i]) => `${i}/${item.kls}`).join(',')}` }];
  }));
}
const amber = (a) => a.kind === 'over' || a.kind === 'noscan'; // Over produced and Not scanned: amber (the horn too, like every alert)

// key -> when it was closed (ms), so "Alert again" can bring a red one back (2026-12-01); the old saved list of keys still reads
let closedAlerts = new Map();
try {
  const saved = JSON.parse(localStorage.getItem('plan_board_closed_alerts') || '[]');
  closedAlerts = new Map(Array.isArray(saved) ? saved.map((k) => [k, Date.now()]) : Object.entries(saved));
} catch { /* not remembered: OK still hides it until a reload */ }
// Alert again (Settings, option B, the user 2026-12-01): a red alert closed this long ago and still not fixed comes back
const againDue = (a, at) => !amber(a) && (boardData?.alert_again ?? 0) > 0 && Date.now() - at >= boardData.alert_again * 60000;
const alertStack = document.querySelector('#alert_stack');
const heardAlerts = new Set(); // alerts already READ OUT on this page (one waiting for the first click is not in it yet)

// The voice of a new alert on /board (the user, 2026-11-20: read out what is wrong, like text to speech, not a siren):
// the browser's own speech (speechSynthesis, no sound file, no server). Always on (the user, 2026-11-23): it just speaks;
// only when the browser refuses (error "not-allowed": nobody clicked the page yet and the TV browser does not allow
// sound by itself) the TV shows "Turn on alert sound", and the alerts it could not read are read after that click.
const soundBtn = document.querySelector('#sound_btn');
let soundBlocked = false;
const canSpeak = () => 'speechSynthesis' in window && !soundBlocked;
function soundState() {
  if (soundBtn) soundBtn.hidden = !soundBlocked || !('speechSynthesis' in window);
}
// ONE voice in every browser (the user, 2026-11-24: the voice changed between Chrome and Edge): Windows' own Microsoft Zira,
// the only voice both browsers share (Edge's Natural and Chrome's Google voices exist in one browser only).
// No Zira (not Windows): a local en-US voice, then any English one.
function bestVoice() {
  const en = speechSynthesis.getVoices().filter((v) => v.lang.startsWith('en'));
  return en.find((v) => /zira/i.test(v.name)) || en.find((v) => v.localService && v.lang === 'en-US' && !/david|mark/i.test(v.name)) || en[0] || null;
}
window.speechSynthesis?.getVoices(); // starts loading the voice list (it comes later, with "voiceschanged")
function speak(text, volume = 1, keys = [], onend = null, rate = 1, waited = false) {
  // The voice list loads late: speaking before it would use the browser's default voice (often David, a man; the user
  // wants Zira, the woman, 2026-11-24). Wait for it once, at most 1.5 s, then speak anyway.
  if (!waited && !speechSynthesis.getVoices().length) {
    let done = false;
    const go = () => { if (!done) { done = true; speak(text, volume, keys, onend, rate, true); } };
    speechSynthesis.addEventListener('voiceschanged', go, { once: true });
    setTimeout(go, 1500);
    return;
  }
  const u = Object.assign(new SpeechSynthesisUtterance(text), { lang: 'en-US', rate, volume });
  if (onend) u.onend = onend;
  const voice = bestVoice();
  if (voice) u.voice = voice;
  u.onerror = (e) => {
    if (e.error !== 'not-allowed') return;
    soundBlocked = true;
    keys.forEach((k) => heardAlerts.delete(k)); // not heard: read again after the click
    soundState();
  };
  speechSynthesis.speak(u); // queued: several alerts are read one after another
}
// The factory horn (option J, the user 2026-11-23; built by hand, public/assets/sounds/alert-horn.wav) plays first, then the voice says the error.
const horn = soundBtn?.dataset.sound ? new Audio(soundBtn.dataset.sound) : null;
function sayAlert(alerts) { // true when read out
  soundState();
  if (!canSpeak()) return false;
  const keys = alerts.map((a) => a.key);
  // Said again and again while its card is in the middle, until OK or the 20 s end (the user, 2026-11-23).
  // One natural sentence (the user, 2026-11-23: 0.7 letter by letter was too slow and robotic): the line first, then the
  // machine letter by letter, then what is different, all a little slower (0.9); the horn already says "error".
  // The card in the middle zooms bigger once its sentence is spoken and stays big until it closes (the user, 2026-11-28).
  const say = (a) => {
    if (shownAlert === a.key) alertStack.querySelector('.alert-pop.is-main')?.classList.add('is-speaking');
    speak(`${a.line}, machine ${a.code.split('').join(' ')}. ${a.said}.`, 1, [a.key], () => {
      const again = () => shownAlert === a.key && !alertStack.querySelector('.alert-pop.is-main.is-out'); // not while it fades out
      if (again()) setTimeout(() => { if (again()) say(a); }, 600);
    }, 0.9);
  };
  const read = () => alerts.forEach(say);
  if (!horn) { read(); return true; } // every alert has the horn, Mismatch, Over produced and Not scanned alike (the user, 2026-11-25)
  horn.currentTime = 0;
  horn.onended = read; // one horn for every alert that came together, then each is read
  horn.play().catch((e) => {
    if (e.name !== 'NotAllowedError') { read(); return; } // no horn (file missing): the voice still says it
    soundBlocked = true;
    keys.forEach((k) => heardAlerts.delete(k)); // not heard: horn and voice again after the click
    soundState();
  });
  return true;
}
if (soundBtn && 'speechSynthesis' in window) {
  speak(' ', 0); // a silent try on load: shows the button now if the browser blocks sound, not at the first alert
  // any click on the page turns the voice on, and the alerts that could not be read are read out then
  document.addEventListener('click', () => {
    if (!soundBlocked) return;
    soundBlocked = false;
    soundState();
    if (boardData) renderAlerts();
  });
  soundBtn.addEventListener('click', () => { // a test: the horn, then one sentence
    const done = () => speak('Alert sound is on.');
    if (!horn) return done();
    horn.currentTime = 0;
    horn.onended = done;
    horn.play().catch(done);
  });
}
const alertBell = document.querySelector('#alert_bell');

// One alert card: red band (line, Mismatch), the machine code, Plan next to Scanned, who scanned, a "tap anywhere" hint (option C + text B, 2026-11-23).
function alertCard(a) {
  const card = el('section', amber(a) ? 'alert-pop is-over' : 'alert-pop', undefined, alertStack); // is-over: amber
  card.setAttribute('role', 'alert');
  const head = el('div', 'alert-pop-head', undefined, card);
  el('span', 'alert-pop-line', a.line, head);
  const kind = el('span', 'alert-pop-kind', undefined, head);
  kind.innerHTML = ALERT_ICON; // fixed icon, the triangle of the "not registered" tag
  kind.append({ over: ' Over produced', noscan: ' No material scanned', mats: ' Over Kg' }[a.kind] ?? ' Mismatch');
  if (a.test) el('span', 'alert-pop-test', 'TEST', head.firstChild); // a Settings -> Test data scan: it alerts like a real one (horn + voice, the user 2026-11-23), only tagged
  el('p', 'alert-pop-label', 'Machine', card);
  el('p', 'alert-pop-code', a.code, card);
  const grid = el('div', 'alert-pop-rows', undefined, card);
  (a.cols ?? ['', 'Plan', 'Scanned']).forEach((t) => el('span', 'alert-pop-col', t, grid));
  for (const r of a.rows) {
    el('span', 'alert-pop-key', r.label, grid);
    el('span', 'alert-pop-val', r.plan, grid);
    el('span', r.bad ? `alert-pop-val ${amber(a) ? 'is-over' : 'is-bad'}` : 'alert-pop-val', r.scan, grid);
  }
  el('span', 'alert-pop-key', a.byLabel ?? 'Scanned by', grid);
  el('span', 'alert-pop-val alert-pop-by', [a.time, a.by].filter(Boolean).join(' · ') || '—', grid);
  el('p', 'alert-pop-hint', 'Tap anywhere to close', card); // no OK button: a tap anywhere on the screen closes it (the user, 2026-11-28)
  return card;
}
alertStack?.addEventListener('click', () => { if (shownAlert) closeShown(); });
document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && shownAlert && !alertStack.hidden) closeShown(); });

// /board: ONE big alert at a time in the middle (the user, 2026-11-23). Alerts that come while one is up show for a
// moment, then zoom out into the "More alerts" notif at the top right; a tap anywhere, or 20 s, closes the one shown and the next
// zooms in from the notif. Each is read out (horn + voice) when it is the one in the middle.
const ALERT_SECONDS = 20; // the user, 2026-11-23 (was 15)
const NO_MOTION = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
let shownAlert = null; // key of the card in the middle
let shownTimer = 0;
const stacked = new Set(); // keys already shown or sent to the notif on this page
function closeShown() {
  clearTimeout(shownTimer);
  if (shownAlert) closedAlerts.set(shownAlert, Date.now());
  shownAlert = null;
  window.speechSynthesis?.cancel(); // the voice stops with its card
  horn?.pause();
  renderAlerts();
}
// The 20 s end: the voice stops, the card fades out over 1 s, then closes (a tap still closes at once; the user, 2026-11-28).
const ALERT_OUT_MS = 1000;
function fadeShown() {
  const card = alertStack.querySelector('.alert-pop.is-main');
  if (!card || NO_MOTION) return closeShown();
  window.speechSynthesis?.cancel();
  horn?.pause();
  card.classList.add('is-out');
  shownTimer = setTimeout(closeShown, ALERT_OUT_MS);
}
// The offset from the middle of the screen to the notif, for the zoom to / from it.
function toNotif(notif) {
  const n = notif.getBoundingClientRect();
  return `translate(calc(-50% + ${n.left + n.width / 2 - innerWidth / 2}px), calc(-50% + ${n.top + n.height / 2 - innerHeight / 2}px)) scale(0.06)`;
}
function stackAlerts(open) {
  if (!open.length) {
    clearTimeout(shownTimer);
    shownAlert = null;
    alertStack.textContent = '';
    alertStack.hidden = true;
    return;
  }
  alertStack.hidden = false;
  let notif = alertStack.querySelector('.alert-notif');
  if (!notif) {
    notif = el('div', 'alert-notif', undefined, alertStack);
    notif.innerHTML = BELL_ICON; // fixed icon
    el('span', undefined, 'More alerts', notif);
    el('b', 'alert-notif-n', '0', notif);
  }
  let current = open.find((a) => a.key === shownAlert);
  if (!current) { // nothing in the middle yet, or it was closed: the one waiting longest in the notif, else the newest
    current = [...open].reverse().find((a) => stacked.has(a.key)) ?? open[0];
    const fromNotif = stacked.has(current.key) && !notif.hidden;
    alertStack.querySelector('.alert-pop.is-main')?.remove();
    const card = alertCard(current);
    card.classList.add('is-main');
    if (fromNotif && !NO_MOTION) {
      card.classList.add('no-pop-in'); // the zoom from the notif replaces the pop-in; the border light and pulse stay
      card.style.transition = 'none';
      card.style.transform = toNotif(notif);
      card.style.opacity = '0';
      requestAnimationFrame(() => requestAnimationFrame(() => { card.style.transition = ''; card.style.transform = ''; card.style.opacity = ''; }));
    }
    shownAlert = current.key;
    stacked.add(current.key);
    clearTimeout(shownTimer);
    shownTimer = setTimeout(fadeShown, ALERT_SECONDS * 1000);
  }
  if (!heardAlerts.has(current.key) && sayAlert([current])) heardAlerts.add(current.key); // read out once; again after the click while the voice is off
  const waiting = open.filter((a) => a.key !== current.key);
  for (const a of waiting.filter((x) => !stacked.has(x.key))) { // a new one while a card is up: shown, then into the notif
    stacked.add(a.key);
    const fly = alertCard(a);
    fly.classList.add('is-fly');
    setTimeout(() => {
      notif.hidden = false;
      if (!NO_MOTION) { fly.style.transform = toNotif(notif); fly.style.opacity = '0'; }
      setTimeout(() => fly.remove(), NO_MOTION ? 0 : 600);
    }, 1000);
  }
  notif.hidden = !waiting.length;
  notif.querySelector('.alert-notif-n').textContent = String(waiting.length);
  notif.classList.remove('is-bump');
  void notif.offsetWidth; // restart the little bump when the count changes
  if (notif.dataset.n !== String(waiting.length)) notif.classList.add('is-bump');
  notif.dataset.n = String(waiting.length);
}

// Dashboard: only a bell in the header with a red dot and the count; a click lists them and opens that machine's line.
const bellFilters = el('div', 'bell-filters');
const bellFilter = { kind: 'all', line: 'all' };
// the bell's items: a Part Code or Material row in red = that difference; "No material" and "Over produced" have their own kind
const bellKinds = (a) => (['noscan', 'over'].includes(a.kind) ? [a.kind] : [...new Set(a.rows.filter((r) => r.bad).map((r) => (/Material/.test(r.label) ? 'material' : 'part')))]);
function renderAlerts() {
  const list = notSameList();
  const keys = new Set(list.map((a) => a.key));
  const byKey = new Map(list.map((a) => [a.key, a]));
  // forget the machines that are the same again, and the red ones due to come back (Alert again)
  closedAlerts = new Map([...closedAlerts].filter(([k, at]) => keys.has(k) && !againDue(byKey.get(k), at)));
  try { localStorage.setItem('plan_board_closed_alerts', JSON.stringify(Object.fromEntries(closedAlerts))); } catch { /* fine */ }
  if (alertStack) {
    stackAlerts(list.filter((a) => !closedAlerts.has(a.key)));
    return;
  }
  if (!alertBell) return;
  const dot = alertBell.querySelector('.bell-dot');
  dot.hidden = !list.length;
  dot.textContent = String(list.length);
  alertBell.setAttribute('aria-label', list.length ? `${list.length} ${list.length === 1 ? 'alert' : 'alerts'}` : 'No alerts');
  const menu = document.querySelector('#alert_menu');
  if (menu.contains(document.activeElement) && document.activeElement.tagName === 'SELECT') return; // a dropdown is open: the next refresh redraws
  const keep = menu.scrollTop; // the 15 s refresh keeps the open list where the reader was (bug fixed 2026-11-23)
  menu.textContent = '';  requestAnimationFrame(() => { menu.scrollTop = keep; });
  // option C (the user, 2026-11-23): a card with a head "Alerts" + count, one item per machine with Plan next to Scanned
  const head = el('div', 'bell-head', undefined, menu);
  el('span', undefined, 'Alerts', head);
  if (list.length) el('b', 'bell-count', String(list.length), head);
  if (!list.length) el('p', 'text-sm text-muted bell-empty', 'No alerts this shift.', menu);
  menu.append(bellFilters); // the same two dropdowns as the Alert history (the user, 2026-12-09)
  const shown = filterAlerts(bellFilters, list, bellKinds, bellFilter, renderAlerts);
  // a NEW alert opens the list by itself, with "New" (the user, 2026-12-01, like the Plan page); the keys this browser
  // already showed are remembered, so a reload or the 15 s refresh does not open it again
  // key -> when it was shown (ms); a red one still there after "Alert again" minutes opens the list again (2026-12-01)
  let seen = {};
  try {
    const saved = JSON.parse(localStorage.getItem('plan_board_bell_keys') ?? '{}');
    seen = Array.isArray(saved) ? Object.fromEntries(saved.map((k) => [k, Date.now()])) : saved;
  } catch { /* fine */ }
  const fresh = new Set(list.filter((a) => !(a.key in seen) || againDue(a, seen[a.key])).map((a) => a.key));
  if (fresh.size) {
    menu.hidden = false;
    ringBell(alertBell);
    alertBell.setAttribute('aria-expanded', 'true');
    closeBellLater(menu);
    const now = Date.now();
    const times = Object.fromEntries(list.map((a) => [a.key, fresh.has(a.key) ? now : seen[a.key]]));
    try { localStorage.setItem('plan_board_bell_keys', JSON.stringify(times)); } catch { /* opens again after a reload, still works */ }
  }
  for (const a of shown) {
    const item = el('button', `bell-item${amber(a) ? ' is-over' : ''}${fresh.has(a.key) ? ' is-new' : ''}`, undefined, menu);
    item.type = 'button';
    const top = el('span', 'bell-top', undefined, item);
    el('b', 'bell-code', a.code, top);
    el('span', 'text-xs text-muted', [a.line, a.time].filter(Boolean).join(' · '), top);
    const rows = el('span', 'bell-rows', undefined, item);
    for (const r of a.rows) {
      el('span', 'bell-key', r.label.replace('Part Code', 'Part').replace('Material', 'Mat.'), rows);
      el('span', undefined, r.plan, rows);
      el('span', r.bad ? (amber(a) ? 'is-over' : 'is-bad') : undefined, r.scan, rows);
    }
    if (a.by) el('span', 'text-xs text-muted', `By ${a.by}`, item);
    item.addEventListener('click', () => { // open that machine's line
      menu.hidden = true;
      alertBell.setAttribute('aria-expanded', 'false');
      selected = a.line;
      try { localStorage.setItem(LINE_KEY, a.line); } catch { /* fine */ }
      renderBoard();
      [...boardLines.querySelectorAll('.mcard-head')].find((h) => h.firstChild?.textContent === a.code)?.scrollIntoView({ block: 'center' });
    });
  }
}
// A list the bell opened by itself closes after 30 s, but not while the mouse or the keyboard focus is in it (the user 2026-12-04).
let bellTimer;
function closeBellLater(menu) {
  clearTimeout(bellTimer);
  bellTimer = setTimeout(function tryClose() {
    if (menu.hidden) return;
    if (menu.matches(':hover, :focus-within')) { bellTimer = setTimeout(tryClose, 5000); return; }
    menu.hidden = true;
    alertBell.setAttribute('aria-expanded', 'false');
  }, 30000);
}
alertBell?.addEventListener('click', () => {
  clearTimeout(bellTimer); // opened by hand: stays open
  const menu = document.querySelector('#alert_menu');
  menu.hidden = !menu.hidden;
  alertBell.setAttribute('aria-expanded', String(!menu.hidden));
});
document.addEventListener('keydown', (e) => { // Esc closes the bell's list too (2026-12-01, it now opens by itself)
  const menu = document.querySelector('#alert_menu');
  if (e.key === 'Escape' && alertBell && !menu.hidden) { menu.hidden = true; alertBell.setAttribute('aria-expanded', 'false'); alertBell.focus(); }
});
document.addEventListener('click', (e) => { // a click outside closes the bell's list
  if (alertBell && !alertBell.parentElement.contains(e.target)) {
    document.querySelector('#alert_menu').hidden = true;
    alertBell.setAttribute('aria-expanded', 'false');
  }
});

// Same as plan: something of the plan was checked as right (a ✓ on the card) and nothing on the machine differs.
const isSame = (m) => !(WALL ? wallWrong(m) : m.status === 'wrong')
  && (m.status === 'ok' || m.items.some((i) => i.scan === 'ok' || (i.run_scan && !i.run_scan.why)));

// The Different from plan page (option C, the user 2026-12-08): one box per line with how many differ, then the picked
// line's different machines as the same Plan + Running cards as the Dashboard. First shown: the first line with any.
function renderDifferent(lines) {
  const counts = lines.map((l) => countsOf(l).wrong);
  if (!lines.some((l) => l.name === selected)) selected = (lines.find((l, i) => counts[i]) ?? lines[0])?.name;
  const bar = el('div', 'diff-lines', undefined, boardLines);
  bar.setAttribute('role', 'group');
  bar.setAttribute('aria-label', 'Lines');
  lines.forEach((l, i) => {
    const button = el('button', 'diff-line', l.name, bar);
    button.type = 'button';
    button.setAttribute('aria-pressed', String(l.name === selected));
    el('b', counts[i] ? 'is-bad' : undefined, String(counts[i]), button);
    button.addEventListener('click', () => { selected = l.name; renderBoard(); });
  });
  const line = lines.find((l) => l.name === selected);
  if (!line) return;
  const machines = line.machines.filter(wallWrong);
  if (machines.length) renderLine({ ...line, machines });
  else el('p', 'text-sm text-muted', `No machine on ${line.name} is different from the plan.`, boardLines);
}

// One header box: the big number and its words; above 0 it lights up (data-status).
function drawPill(selector, count, mark, words, status) {
  const pill = document.querySelector(selector);
  if (!pill) return; // the Different from plan page has no header boxes
  pill.hidden = false;
  pill.textContent = '';
  const num = document.createElement('strong');
  num.className = 'diff-pill-num';
  num.textContent = `${count ? `${mark} ` : ''}${count}`;
  pill.append(num, ` ${words}`);
  if (count) pill.dataset.status = status; else delete pill.dataset.status;
}

// /board: a floating bar at the left with one button per line, to jump to it without scrolling (the user, 2026-12-09, option B);
// a red dot on a line that has a machine different from the plan, the dark button is the line in view.
const lineJump = ALL_LINES && !DIFF ? el('nav', 'line-jump', undefined, document.body) : null;
lineJump?.setAttribute('aria-label', 'Jump to a line');
function markLineJump() {
  let here = null;
  boardLines.querySelectorAll('.board-line').forEach((s) => { if (s.getBoundingClientRect().top <= window.innerHeight * 0.35) here = s.dataset.line; });
  lineJump.querySelectorAll('button').forEach((b) => b.classList.toggle('is-here', b.dataset.line === (here ?? lineJump.firstChild?.dataset.line)));
}
function drawLineJump(lines) {
  lineJump.textContent = '';
  lines.forEach((line) => {
    const b = el('button', 'line-jump-btn', line.name.replace(/^Line\s*/i, 'L'), lineJump);
    b.type = 'button';
    b.dataset.line = line.name;
    b.title = line.name;
    if (countsOf(line).wrong) el('i', 'line-jump-dot', undefined, b);
    b.addEventListener('click', () => [...boardLines.querySelectorAll('.board-line')].find((s) => s.dataset.line === line.name)?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
  });
  markLineJump();
}
if (lineJump) window.addEventListener('scroll', markLineJump, { passive: true });

// /board: once scrolled down, a floating button at the middle right goes back to the top (the user, 2026-12-15).
const toTop = ALL_LINES ? el('button', 'to-top', undefined, document.body) : null;
if (toTop) {
  toTop.type = 'button';
  toTop.hidden = true;
  toTop.title = 'Back to top';
  toTop.setAttribute('aria-label', 'Back to top');
  toTop.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>';
  toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
  const showToTop = () => { toTop.hidden = window.scrollY < 300; };
  window.addEventListener('scroll', showToTop, { passive: true });
  showToTop();
}

function renderBoard() {
  // Redrawing empties the board for a moment, which pulled the page back to the top on every 30 s refresh (the user
  // noticed, 2026-11-18): keep the scroll position and put it back at the end.
  const scroller = document.querySelector('.rail-page-main'); // the Dashboard with a rail scrolls inside it from 900px (2026-12-10)
  const keepY = window.scrollY;
  const keepIn = scroller?.scrollTop ?? 0;
  boardLines.textContent = '';
  const lines = boardData.lines;
  if (DIFF) {
    renderDifferent(lines);
  } else if (ALL_LINES) {
    lines.forEach(renderLine); // /board: every line one under the other, no tabs (the user, 2026-11-20)
    drawLineJump(lines);
  } else { // Dashboard: one tab per line
    selected = pickLine(lines.map((l) => l.name), selected, LINE_KEY);
    renderLineTabs(boardLines, lines.map((l) => ({ name: l.name, badge: badgeOf(countsOf(l)) })), selected, LINE_KEY, (name) => { selected = name; renderBoard(); }, WALL);
    const line = lines.find((l) => l.name === selected);
    if (line) renderLine(line);
  }
  document.querySelector('#page_day').textContent = boardData.day; // the shift changes at 07:00 and 19:00 while the page stays open
  delete boardUpdated.dataset.stale;
  if (boardData.live) viewing = ''; // picking the shift running now (or a future one) is live again
  // the 30 s refresh must not reset the picker while someone is choosing
  if (pickDate && boardData.shift && !document.querySelector('#shift_pick').contains(document.activeElement)) [pickDate.value, pickKey.value] = boardData.shift.split(' ');
  if (cardView?.open && openCode) { // the 30 s refresh redraws the open machine too; its eye is a new button now
    opener = [...boardLines.querySelectorAll('.mpair.is-clickable')].find((p) => p.dataset.code === openCode) ?? null;
    openView(openCode, document.activeElement?.dataset?.role ?? 'close');
  }
  { // all lines: how many machines are the same as the plan and how many differ, in the top right (the user 2026-11-28; Same 2026-12-08)
    const machines = boardData.lines.flatMap((l) => l.machines);
    const wrong = boardData.lines.reduce((sum, l) => sum + countsOf(l).wrong, 0);
    drawPill('#board_same', machines.filter(isSame).length, '✓', 'same as plan', 'ok');
    drawPill('#board_diff', wrong, '✗', 'different from plan', 'wrong');
    // the box and the way back keep a picked past shift
    const picked = boardData.live === false ? `?shift=${encodeURIComponent(boardData.shift)}` : '';
    document.querySelectorAll('a#board_diff, #diff_back').forEach((a) => { a.href = a.getAttribute('href').split('?')[0] + picked; });
  }
  if (boardData.live === false) {
    boardUpdated.dataset.past = '';
    boardUpdated.textContent = 'Past shift · read only';
  } else {
    delete boardUpdated.dataset.past;
    boardUpdated.textContent = `Live · updated ${boardData.updated}`; // the board refreshes by itself every 30 seconds
  }
  equalize();
  window.scrollTo(0, keepY);
  if (scroller) scroller.scrollTop = keepIn;
  renderAlerts();
  renderHistory();
  // Settings -> General "Alert sound": an open TV takes the new sound with the next refresh, no reload (2026-11-23)
  if (horn && boardData.sound && horn.getAttribute('src') !== boardData.sound) horn.src = boardData.sound;
  const banner = document.querySelector("#test_banner"); // Settings -> Test data: a banner while the shown shift has test data
  if (banner) { banner.hidden = !boardData.test; document.querySelector("#test_banner_text").textContent = boardData.test ?? ""; }
}

// Alert history (option A, the user 2026-11-23): a button beside the shift picker with the count, and a side panel at the
// right with one card per "not same" scan of the shown shift (board data `alerts`, newest first, up to 50).
const historyBtn = document.querySelector('#history_btn');
const historyPanel = document.querySelector('#history_panel');
// The filter buttons (the user, 2026-12-09): one per kind of alert that is in the list, with its count; "All" shows everything.
const historyFilter = { kind: 'all', line: 'all' };
function renderHistory() {
  if (!historyBtn || !boardData) return;
  const alerts = boardData.alerts ?? [];
  const count = historyBtn.querySelector('.history-count');
  count.hidden = !alerts.length;
  count.textContent = String(alerts.length);
  const shown = filterAlerts(document.querySelector('#history_filters'), alerts, kindsOf, historyFilter, renderHistory);
  const list = document.querySelector('#history_list');
  const keep = list.scrollTop; // the 15 s refresh keeps the panel where the reader was (bug fixed 2026-11-23)
  list.textContent = '';
  requestAnimationFrame(() => { list.scrollTop = keep; });
  if (!alerts.length) el('p', 'text-sm text-muted', 'No alerts: every scan was the same as the plan.', list);
  for (const a of shown) { // the card of Settings -> Alerts
    const over = a.kind === 'over'; // Over produced (ScanService::overMax, 2026-11-24): amber, Max next to Produced
    const noscan = a.kind === 'noscan'; // Not scanned (ScanService::noScan, 2026-11-25): amber, Produced next to "No scan"
    const stockLow = a.kind === 'stock'; // Not enough stock (ScanService::noStock, 2026-12-04): amber, Had next to Took
    const card = el('article', over || noscan || stockLow ? 'alert-card is-over' : 'alert-card', undefined, list);
    const head = el('div', 'alert-card-head', undefined, card);
    el('span', undefined, over ? `${a.line} · Over produced` : noscan ? `${a.line} · No material scanned` : stockLow ? `${a.line} · Not enough stock` : a.kind === 'kg' ? `${a.line} · Over Kg` : a.line, head);
    el('span', undefined, a.time, head);
    const body = el('div', 'alert-card-body', undefined, card);
    el('p', 'alert-card-code', a.machine, body);
    const rows = el('dl', 'alert-card-rows', undefined, body);
    el('dt', undefined, '', rows);
    if (noscan) {
      el('dd', 'alert-card-col', 'Produced', rows);
      el('dd', 'alert-card-col', 'Scan', rows);
      el('dt', undefined, a.plan_code, rows);
      el('dd', undefined, pcs(a.produced), rows);
      el('dd', 'is-over', 'No scan', rows);
      el('p', 'alert-card-by', `First box at ${a.time}`, body);
      continue;
    }
    if (stockLow) {
      el('dd', 'alert-card-col', 'In system', rows);
      el('dd', 'alert-card-col', 'Taken', rows);
      el('dt', undefined, `${a.material} · ${a.form}`, rows);
      el('dd', undefined, kgText(a.before), rows);
      el('dd', 'is-over', `${kgText(a.kg)} · left ${kgText(a.after)}`, rows);
      el('p', 'alert-card-by', `Loaded anyway · count the stock in · By ${a.by}`, body);
      continue;
    }
    if (over) {
      el('dd', 'alert-card-col', 'Max', rows);
      el('dd', 'alert-card-col', 'Produced', rows);
      el('dt', undefined, a.plan_code, rows);
      el('dd', undefined, pcs(a.max), rows);
      el('dd', 'is-over', pcs(a.produced), rows);
      el('p', 'alert-card-by', `Passed the max at ${a.time}`, body);
      continue;
    }
    if (a.kind === 'kg') { // Over Kg (ScanService::overKg, 2026-11-26): red like the popup, Max next to Loaded
      el('dd', 'alert-card-col', 'Max', rows);
      el('dd', 'alert-card-col', 'Loaded', rows);
      el('dt', undefined, a.plan_code, rows);
      el('dd', undefined, kgText(a.max), rows);
      el('dd', 'is-bad', kgText(a.kg), rows);
      el('p', 'alert-card-by', `Passed the max at ${a.time} · By ${a.by}`, body);
      continue;
    }
    el('dd', 'alert-card-col', 'Plan', rows);
    el('dd', 'alert-card-col', 'Scanned', rows);
    for (const [label, plan, scan, bad] of [[a.part_label ?? 'Part Code', a.plan_code, a.part_code, a.part_bad], ['Material', a.plan_material, a.material, a.material_bad]]) {
      el('dt', undefined, label, rows);
      el('dd', undefined, plan ?? '—', rows);
      el('dd', bad ? 'is-bad' : undefined, scan ?? '—', rows);
    }
    el('p', 'alert-card-by', `By ${a.by}`, body);
  }
}
function showHistory(open) {
  historyPanel.hidden = !open;
  historyBtn.setAttribute('aria-expanded', String(open));
  if (open) document.querySelector('#history_close').focus();
  else historyBtn.focus();
}
if (historyBtn) {
  historyBtn.addEventListener('click', () => showHistory(historyPanel.hidden));
  document.querySelector('#history_close').addEventListener('click', () => showHistory(false));
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !historyPanel.hidden) showHistory(false); });
  // A click anywhere outside the panel closes it, and does nothing else (the user, 2026-12-09: "pindutin kahit saan"); the
  // button that opens it keeps toggling it.
  document.addEventListener('click', (e) => {
    if (historyPanel.hidden || e.composedPath().includes(historyPanel) || e.composedPath().includes(historyBtn)) return;
    e.preventDefault();
    e.stopPropagation();
    showHistory(false);
  }, true);}

// Every Plan part of the open line as tall as the tallest Plan part, and every Running part as the tallest Running part
// (the user, 2026-11-19: equal boxes), so the line between Plan and Running is at the same height on every card.
// From 640px only (on a phone the cards are one column); measured at their natural height, then set as min-height.
// The rows of side-by-side run columns at one height (the user, 2026-12-09: "pantay pantay"): a wrapped value or badge in
// one column no longer pushes that column's rows below the others. Plan and Running columns both have .mrun-cols.
function alignRows(root) {
  const cell = (n) => (n.tagName === 'DT' ? n.nextElementSibling : n); // a dl row is sized through its value
  root.querySelectorAll('.mrun-cols').forEach((cols) => {
    const rows = [...cols.children].map((col) => [...col.querySelectorAll(':scope > dl > dt, :scope > .run-note, :scope > .mrun-by')]);
    rows.flat().forEach((n) => { cell(n).style.minHeight = ''; });
    if (rows.length < 2 || getComputedStyle(cols).display !== 'grid') return; // one column, or stacked on a phone
    const height = (n) => Math.max(n.offsetHeight, cell(n).offsetHeight);
    for (let i = 0; i < Math.max(...rows.map((r) => r.length)); i += 1) {
      const h = Math.max(...rows.map((r) => (r[i] ? height(r[i]) : 0)));
      rows.forEach((r) => { if (r[i]) cell(r[i]).style.minHeight = `${h}px`; });
    }
  });
}
// One line per row (option C, the user 2026-12-09: "fix nato sa lahat height and width"): a value or label too long for its
// column gets smaller letters, down to 60%, then "…" (CSS); the Total Produced rows all take the tallest one's height.
function fitText(root) {
  root.querySelectorAll(':is(.mcard, .mrun) .item-fields > :is(dt, dd.text-sm)').forEach((n) => {
    n.style.fontSize = '';
    if (n.classList.contains('prod-row') || !n.clientWidth || n.scrollWidth <= n.clientWidth) return;
    const base = parseFloat(getComputedStyle(n).fontSize);
    for (let size = base - 0.5; size >= base * 0.6 && n.scrollWidth > n.clientWidth; size -= 0.5) n.style.fontSize = `${size}px`;
    if (n.scrollWidth > n.clientWidth) n.title = n.textContent; // still cut with "…": the whole name on hover
  });
  const rows = [...root.querySelectorAll('dd.prod-row')];
  rows.forEach((n) => { n.style.minHeight = ''; });
  const tallest = Math.max(0, ...rows.map((n) => n.offsetHeight));
  rows.forEach((n) => { n.style.minHeight = `${tallest}px`; });
}

// Equal columns that fill the row (the user, 2026-12-09: "may space sa gilid"): as many --col wide columns as fit, a card
// one column per run. A row that closes because the next card does not fit (a 2+ run card) stretches its cards over the
// whole row, option C (the user, 2026-12-09: "C siguro"); the last row keeps the normal width. The grid has lcm(1..n)
// tracks so every row splits evenly.
function columns() {
  const rem = parseFloat(getComputedStyle(document.documentElement).fontSize);
  const gcd = (a, b) => (b ? gcd(b, a % b) : a);
  boardLines.querySelectorAll('.mcards').forEach((grid) => {
    const style = getComputedStyle(grid);
    const px = (name) => parseFloat(style.getPropertyValue(name)) * rem;
    const n = Math.max(1, Math.floor((grid.clientWidth + px('--gap')) / (px('--col') + px('--gap'))));
    const unit = Array.from({ length: n }, (_, i) => i + 1).reduce((a, b) => (a * b) / gcd(a, b)); // lcm(1..n)
    const rows = [[]];
    let used = 0;
    [...grid.children].forEach((card) => {
      const span = Math.min(Number(card.dataset.items) || 1, n);
      if (used + span > n) { rows.push([]); used = 0; }
      rows.at(-1).push([card, span]);
      used += span;
    });
    grid.style.display = 'grid';
    grid.style.gridTemplateColumns = `repeat(${unit}, minmax(0, 1fr))`;
    rows.forEach((row, i) => {
      const total = row.reduce((sum, [, span]) => sum + span, 0);
      const per = unit / (i < rows.length - 1 && row.length > 1 ? total : n);
      row.forEach(([card, span]) => { card.style.gridColumn = `span ${span * per}`; });
    });
  });
}
function equalize() {
  columns();
  fitText(boardLines);
  alignRows(boardLines);
  // The whole line, every card with or without content (the user, 2026-12-09: "pantay lahat ... kahit may laman or wala";
  // per row and one-run cards at their own size were tried that day and dropped).
  const lines = [...boardLines.querySelectorAll('.board-line')].map((line) => [
    [...line.querySelectorAll('.mpair > .mcard')], [...line.querySelectorAll('.mpair > .mrun')]]);
  lines.flat(2).forEach((n) => { n.style.minHeight = ''; });
  if (!window.matchMedia('(min-width: 640px)').matches) return;
  boardLines.classList.add('is-measuring');
  const tallest = (list) => Math.max(0, ...list.map((n) => n.getBoundingClientRect().height));
  const heights = lines.map(([parts, runs]) => [tallest(parts), tallest(runs)]); // per line: /board shows every line at once
  boardLines.classList.remove('is-measuring');
  lines.forEach(([parts, runs], i) => {
    parts.forEach((n) => { n.style.minHeight = `${Math.ceil(heights[i][0])}px`; });
    runs.forEach((n) => { n.style.minHeight = `${Math.ceil(heights[i][1])}px`; });
  });
}
let resizeTimer = 0;
window.addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(equalize, 150); });

// The date picker and Day/Night (Dashboard only): viewing = "2026-11-16 night", or '' for the shift running now.
let viewing = new URLSearchParams(window.location.search).get('shift') ?? ''; // the shift carried between the Dashboard and the Different page
const pickDate = document.querySelector('#pick_date');
const pickKey = document.querySelector('#pick_key');
function pickShift() {
  if (!pickDate.value) return;
  viewing = `${pickDate.value} ${pickKey.value}`; // the server shows the shift running now for a future one
  document.activeElement?.blur(); // so the answer can set the picker (a future shift turns back to now)
  loadBoard();
}
pickDate?.addEventListener('change', pickShift);
// Chrome opens the calendar only from its small icon; open it from anywhere on the field (the user could not open it).
pickDate?.addEventListener('click', () => { try { pickDate.showPicker(); } catch { /* old browser: typing still works */ } });
pickKey?.addEventListener('change', pickShift);

async function loadBoard() {
  try {
    const url = viewing ? `${board.dataset.boardUrl}?shift=${encodeURIComponent(viewing)}` : board.dataset.boardUrl;
    const res = await fetch(url, { headers: { Accept: 'application/json' } });
    const data = await res.json();
    if (data.ok) {
      boardData = data;
      if (typeof data.card_view === 'boolean') {
        cardViewOn = data.card_view;
        if (!cardViewOn && cardView.open) cardView.close();
      }
      renderBoard();
    }
  } catch (err) {
    console.error('Board refresh failed:', err); // the cause, for whoever opens the console (a drawing error was hidden here, 2026-11-23)
    // keep the last board on screen; the next refresh tries again, and the header says it is not live
    if (boardData) {
      boardUpdated.dataset.stale = '';
      boardUpdated.textContent = `Not updating · last ${boardData.updated}`;
    } else {
      boardLines.textContent = ''; // the first load failed: drop the skeleton and say so
      el('p', 'text-sm text-muted', 'Could not load the board. It tries again in 30 seconds.', boardLines);
    }
  }
}

loadBoard();
setInterval(() => { if (!document.hidden && !viewing) loadBoard(); }, 15000); // every 15 s (the user, 2026-11-23; was 30 s); a past shift does not change // handlers keep scanning, so refresh on its own

// The bell rings 3 times when a new alert comes in, then stays still (the user 2026-12-01); CSS .bell.is-ringing
function ringBell(button) {
  button.classList.remove('is-ringing');
  void button.offsetWidth; // restart the animation if it is still ringing
  button.classList.add('is-ringing');
  setTimeout(() => button.classList.remove('is-ringing'), 3700);
}
