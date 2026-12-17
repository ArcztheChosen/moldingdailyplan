import { filterAlerts, kindsOf } from './modules/alert-filter.js?v=1'; // the same two dropdowns as the Dashboard bell (the user, 2026-12-09)
// The Plan page (one page since 2026-11-28, option A, the user): the lines on the left, the open line's machines as tiles
// in the middle, the picked machine on the right (its runs: edit, remove; and Add a run). No reload when a line or a machine
// is picked (the address keeps ?code=). The server validates everything (PlannerService); this file only talks to it.
const LINE_KEY = 'plan_board_plan_line'; // the open line, remembered in this browser
const root = document.querySelector('#machine');
const $ = (id) => document.getElementById(id);
let code = root.dataset.code; // the picked machine, '' = none yet
try { if (!code) code = JSON.parse(localStorage.getItem('plan_board_plan_draft') ?? 'null')?.code ?? ''; } catch { /* none */ } // a kept unfinished run opens its machine (2026-12-10)
// Leaving the Plan (the sidebar, a link, a reload) keeps the open machine and an open Edit with what was typed; they come
// back when the Plan opens again on the same shift (option B, the user 2026-12-11: "hindi na alam kung ano machine yung ineedit mo").
const OPEN_KEY = 'plan_board_plan_open';
let kept = null;
try { kept = JSON.parse(localStorage.getItem(OPEN_KEY) ?? 'null'); localStorage.removeItem(OPEN_KEY); } catch { /* none */ }
if (!code && kept?.code) code = kept.code;
let editKept = kept?.edit ?? null; // {id, values}: renderEdit opens with these values once
let data = null;
let machine = null;
let siblings = [];
let lineName = ''; // the line this machine is on, shown before "1 of 19"
let part = null; // the part picked in the form
let editing = 0; // id of the run being edited
let searchTimer = 0;

function el(tag, className, value, parent) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (value !== undefined) node.textContent = value; // textContent only: names come from the database
  if (parent) parent.append(node);
  return node;
}

async function call(url, body) {
  try {
    const res = await fetch(url, body === undefined
      ? { headers: { Accept: 'application/json' } }
      : { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': root.dataset.token }, body: JSON.stringify(body) });
    return { status: res.status, data: await res.json().catch(() => null) };
  } catch {
    return { status: 0, data: null };
  }
}


// 409: the shift ended while the page was open, or another tab picked another shift (the user, 2026-12-14)
const lockedText = (res) => ({ read_only: 'This shift has ended · read only. Reload the page.', stale: 'The shift changed. Reload the page, then try again.' })[res?.error];

function showError(text) {
  $('plan_error').textContent = text;
  $('plan_error').hidden = text === '';
}

// No Cavity / PW / RW: a link that opens that part (+ mold) in the Masterlist, ready to edit (the user 2026-12-10). A run
// being added is kept (keepDraft) and comes back the next time the Plan opens, e.g. from the sidebar: "makikita nila yung unfinish".
const DRAFT_KEY = 'plan_board_plan_draft';
function masterlistHref(code, mold) {
  const q = new URLSearchParams({ q: code, from: 'plan' });
  if (mold) q.set('mold', mold);
  return `${root.dataset.masterlistUrl}?${q}`;
}
function keepDraft() {
  if (!part || !code) return;
  const draft = { code, part: part.code, extra: part.extra ?? null, mold: $('mold').value, target: $('target').value,
    kls: $('kls').dataset.auto !== undefined ? '' : $('kls').value, status: $('status').value, priority: $('priority').value,
    critical: $('critical').critical(), circled: $('circled').circled() };
  try { localStorage.setItem(DRAFT_KEY, JSON.stringify(draft)); } catch { /* not kept, still works */ }
}
function noWeights(code, mold, tag, parent, draft) {
  const box = el(tag, 'part-unreg text-xs', '⚠ No Cavity / PW / RW in the Masterlist · Mats cannot be computed · ', parent);
  const a = el('a', 'part-fix', 'Fill them in the Masterlist', box);
  a.href = masterlistHref(code, mold);
  if (draft) a.addEventListener('click', keepDraft);
  box.append(' or type Mats by hand');
}
// The kept run, back in the add form of its machine (once): the part is read again, so new Cavity / PW / RW count.
async function restoreDraft() {
  let draft = null;
  try { draft = JSON.parse(localStorage.getItem(DRAFT_KEY) ?? 'null'); localStorage.removeItem(DRAFT_KEY); } catch { return; }
  if (!draft || draft.code !== code || !machine || data?.read_only) return;
  const { data: res } = await call(`${root.dataset.partsUrl}?q=${encodeURIComponent(draft.part)}&machine=${encodeURIComponent(code)}`);
  const p = res?.parts?.find((x) => x.code === draft.part && (x.extra ?? null) === draft.extra);
  if (!p) return;
  for (const id of ['mold', 'target', 'kls']) $(id).value = draft[id] ?? '';
  fillStatus($('status'), draft.status ?? '');
  fillPriority($('priority'), draft.priority ?? '');
  criticalButton($('critical'), $('status'), draft.critical);
  circleButton($('circled'), draft.circled);
  setPart(p);
  $('mold').value = draft.mold ?? ''; // setPart just cleared it: back to what was typed
  moldNote();
  fillMats();
  $('form_title').textContent = 'Your unfinished run';
  openAdd();
}

// Mold # of the picked part (design A, the user 2026-12-14): a dropdown of its Masterlist molds, or typed. One mold fills
// itself in; the note under the row says cavity and registration.
function moldOptions() {
  return part?.molds ?? [];
}
function moldNote() {
  const note = $('mold_note'), molds = moldOptions(), typed = $('mold').value.trim();
  note.hidden = !molds.length;
  const m = molds.find((x) => String(x.mold) === typed);
  note.textContent = typed === ''
    ? (molds.length === 1 ? '' : `${molds.length} molds in the Masterlist · pick one or type it`)
    : m ? `Mold #${m.mold}${m.cavity ? ` · ${m.cavity} cavity` : ''}${m.registered === null ? '' : m.registered ? ` · Registered on ${code}` : ` · Not registered on ${code}`}`
      : `Mold #${typed} is not in the Masterlist · type Mats by hand`;
}
function showMolds(all) {
  const list = $('mold_list'), typed = all ? '' : $('mold').value.trim();
  list.textContent = '';
  for (const m of moldOptions().filter((x) => String(x.mold).startsWith(typed))) {
    const b = el('button', 'mold-option', undefined, list);
    b.type = 'button';
    el('span', undefined, `#${m.mold}${m.cavity ? ` · ${m.cavity} cavity` : ''}`, b);
    if (m.registered !== null) el('span', m.registered ? 'mold-reg' : 'mold-unreg', m.registered ? 'Registered' : 'Not registered', b);
    b.addEventListener('click', () => { $('mold').value = String(m.mold); hideMolds(); moldNote(); fillMats(); });
  }
  list.hidden = !list.children.length;
  $('mold_btn').setAttribute('aria-expanded', String(!list.hidden));
}
function hideMolds() {
  $('mold_list').hidden = true;
  $('mold_btn').setAttribute('aria-expanded', 'false');
}
function setMolds() {
  const molds = moldOptions();
  $('mold').value = molds.length === 1 ? String(molds[0].mold) : ''; // another part's Mold # means nothing here
  $('mold_btn').hidden = molds.length < 2;
  hideMolds();
  moldNote();
}

function setPart(p) {
  const wasLocked = part?.registered === false;
  part = p;
  setMolds();
  const chosen = $('part_chosen'); // the same fields as the Excel: name, code, material
  chosen.hidden = !p;
  chosen.textContent = '';
  if (p) {
    for (const [label, value] of [['Name', p.name], ['Part Code', p.code], ['Material', p.material || '—'], ['Material ID', p.resin ?? 'No matching material name']]) {
      el('dt', 'text-xs text-muted', label, chosen);
      el('dd', 'text-sm', value, chosen);
    }
  }
  // No Cavity / PW / RW in the Masterlist: said the moment the part is picked (the user, 2026-12-09), Mats is typed by hand
  if (p && !p.weights) askRemove('No Cavity / PW / RW', `${p.code} has no Cavity, PW or RW in the Masterlist, so Mats cannot be computed. Fill them in the Masterlist now, or type Mats by hand.`, 'Open Masterlist', 'Later', false).then((go) => { if (go) { keepDraft(); location.href = masterlistHref(p.code, $('mold').value.trim()); } }); // the iPhone-style notice, the moment it is picked (the user, 2026-12-09)
  if (p && !p.weights) noWeights(p.code, '', 'dd', chosen, true);
  // A part not registered for this machine gets 4M picked for it, but the planner may still choose another status (the
  // user, 2026-11-26; was locked to 4M since 2026-11-19); another part clears it again.
  if (p?.registered === false) {
    fillStatus($('status'), 'four_m');
    el('dd', 'part-unreg text-xs', `⚠ Not registered on ${code} · 4M is picked, you can change it · an admin approves it before it shows on the Dashboard`, chosen);
  } else if (wasLocked && data) {
    fillStatus($('status'), '');
  }
}

const statusOf = (key) => data.statuses.find((s) => s.key === key);

// A status as a color square, a red star for CRITICAL (the planner's Excel star) and its name; null = no status.
function statusLabel(node, s) {
  node.textContent = '';
  el('span', 'status-dot', undefined, node).style.background = s ? s.color : 'transparent'; // colors from machine_statuses.php
  if (s?.key === 'critical') el('span', 'status-star', '★', node).setAttribute('aria-hidden', 'true');
  el('span', 'status-name', s ? s.name : 'Choose a status', node);
}

// A priority as the Excel's blue numbered circle (the user, 2026-11-20); none = "None".
function priorityLabel(node, p) {
  node.textContent = '';
  if (p) el('span', 'priority-dot', String(p), node).setAttribute('aria-label', `Priority ${p}`);
  else el('span', 'status-name', 'None', node);
}

// The 12 Excel statuses as a dropdown with color squares (option B, the user's choice, 2026-11-17).
const fillStatus = (select, selected) => fillPick(select, selected, [null, ...data.statuses].map((s) => ({ value: s?.key ?? '', text: s?.name ?? '—', item: s })), statusLabel);
// The priority, None or 1 to 20, the same kind of dropdown, each number in its blue circle (the user, 2026-11-20).
const fillPriority = (select, selected) => fillPick(select, selected, [null, ...Array.from({ length: 20 }, (_, i) => i + 1)].map((p) => ({ value: p ? String(p) : '', text: p ? String(p) : 'None', item: p })), priorityLabel);

// The "★ Critical" button beside Priority (option B, the user 2026-11-25): a run may be CRITICAL with any status.
// On = red star. The CRITICAL status turns it on by itself and locks it (it always has the star).
// button.critical() = what to send: the button's own choice (not forced by the CRITICAL status).
function criticalButton(button, statusSelect, on) {
  let chosen = !!on;
  button.type = 'button';
  button.className = 'btn btn-outline crit-btn';
  button.innerHTML = '<span class="crit-star" aria-hidden="true"></span>Critical';
  const sync = () => {
    const forced = statusSelect.value === 'critical';
    const pressed = forced || chosen;
    button.setAttribute('aria-pressed', String(pressed));
    button.firstChild.textContent = pressed ? '★' : '☆';
    button.disabled = forced;
    button.title = forced ? 'The CRITICAL status always has the star' : 'Mark this run critical (red star)';
  };
  button.onclick = () => { chosen = !chosen; sync(); };
  statusSelect.onchange = sync; // one handler: a reset makes a new one, never a stale second
  button.critical = () => chosen && statusSelect.value !== 'critical';
  sync();
}

// The "Circle" button beside ★ Critical, together the Marks group (option B, the user 2026-12-03): the red ring the
// planner draws around a run on the printed sheet. button.circled() = what to send.
function circleButton(button, on) {
  let chosen = !!on;
  button.type = 'button';
  button.className = 'btn btn-outline crit-btn circle-btn';
  button.innerHTML = '<span class="circle-ring" aria-hidden="true"></span>Circle';
  button.title = 'Draw a red circle around this run on the sheet';
  const sync = () => button.setAttribute('aria-pressed', String(chosen));
  button.onclick = () => { chosen = !chosen; sync(); };
  button.circled = () => chosen;
  sync();
}

// A native <select> cannot show colors, a red star or a circle, so a button and a listbox draw it; the hidden <select>
// still holds the value. choices: [{value, text, item}], label(node, item) draws one choice.
function fillPick(select, selected, choices, label) {
  select.textContent = '';
  for (const c of choices) el('option', undefined, c.text, select).value = c.value;
  select.value = selected == null ? '' : String(selected);
  select.hidden = true;
  if (select.nextElementSibling?.classList.contains('status-pick')) select.nextElementSibling.remove();

  const pick = el('div', 'status-pick');
  select.after(pick);
  const btn = el('button', 'input status-btn', undefined, pick);
  btn.type = 'button';
  btn.id = `${select.id}_btn`;
  btn.setAttribute('aria-haspopup', 'listbox');
  btn.setAttribute('aria-expanded', 'false');
  const tag = document.querySelector(`label[for="${select.id}"], label[for="${btn.id}"]`);
  if (tag) tag.htmlFor = btn.id;
  const list = el('ul', 'status-list', undefined, pick);
  list.id = `${select.id}_list`;
  list.setAttribute('role', 'listbox');
  list.hidden = true;
  btn.setAttribute('aria-controls', list.id);

  const items = choices.map((c, i) => {
    const li = el('li', 'status-opt', undefined, list);
    li.id = `${list.id}_${i}`;
    li.setAttribute('role', 'option');
    li.dataset.value = c.value;
    label(li, c.item);
    li.addEventListener('click', () => choose(li.dataset.value, true));
    return li;
  });
  let active = 0;
  const mark = (i) => {
    active = i;
    items.forEach((li, j) => li.classList.toggle('is-active', j === i));
    btn.setAttribute('aria-activedescendant', items[i].id);
    items[i].scrollIntoView({ block: 'nearest' });
  };
  const open = (on) => {
    list.hidden = !on;
    btn.setAttribute('aria-expanded', String(on));
    if (on) mark(Math.max(0, items.findIndex((li) => li.dataset.value === select.value)));
  };
  function choose(value, focus) {
    select.value = value;
    items.forEach((li) => li.setAttribute('aria-selected', String(li.dataset.value === value)));
    label(btn, choices.find((c) => c.value === value)?.item ?? null);
    select.dispatchEvent(new Event('change')); // the ★ Critical button follows the status
    open(false);
    if (focus) btn.focus();
  }
  btn.addEventListener('click', () => open(list.hidden));
  btn.addEventListener('keydown', (e) => {
    if (list.hidden) {
      if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) { e.preventDefault(); open(true); }
      return;
    }
    if (e.key === 'ArrowDown') { e.preventDefault(); mark(Math.min(items.length - 1, active + 1)); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); mark(Math.max(0, active - 1)); }
    else if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choose(items[active].dataset.value, true); }
    else if (e.key === 'Escape') { e.preventDefault(); open(false); }
    else if (e.key === 'Tab') open(false);
  });
  choose(select.value, false);
}

// A click outside an open status list closes it.
document.addEventListener('click', (e) => {
  for (const pick of document.querySelectorAll('.status-pick')) {
    if (!pick.contains(e.target)) {
      pick.querySelector('.status-list').hidden = true;
      pick.querySelector('.status-btn').setAttribute('aria-expanded', 'false');
    }
  }
});

function resetForm() {
  $('mold').value = '';
  setPart(null);
  $('part_q').value = '';
  $('part_results').hidden = true;
  for (const id of ['mold', 'target', 'kls']) $(id).value = '';
  delete $('kls').dataset.auto;
  $('kls').readOnly = false;
  $('kls_calc').hidden = true;
  fillStatus($('status'), '');
  fillPriority($('priority'), '');
  criticalButton($('critical'), $('status'), false);
  circleButton($('circled'), false);
  showError('');
}

// Target is written the Excel way (the user's request, 2026-11-17): capitals while typing, and on leaving the field
// "23000/cont" becomes "23 000 / CONT" (a space every 3 digits of a number of 4 or more digits, spaces around "/").
const formatTarget = (v) => String(v).toUpperCase()
  .replace(/\d{4,}/g, (n) => n.replace(/\B(?=(\d{3})+$)/g, ' '))
  .replace(/\s*\/\s*/g, ' / ')
  .replace(/\s+/g, ' ')
  .trim()
  .replace(/^(\d[\d ]*\d|\d)\s*(?:PCS?)?$/, '$1 PCS'); // one number alone is a count of pieces: "12 000 PCS" (the user, 2026-11-17)
// Mats (kls) the Excel way too (the user's request, 2026-11-17): "65/135" is two amounts, "65 KGS / 135 KGS";
// a bare number (or "65kg") gets " KGS", other text is kept in capitals.
const formatKls = (v) => String(v).toUpperCase().split('/').map((p) => p.trim()).filter(Boolean)
  .map((p) => p.replace(/^(\d+(?:[.,]\d+)?)\s*(?:KGS?|KLS)?$/, '$1 KGS').replace(/\s+/g, ' '))
  .join(' / ');
// Mats from the Target with the planner's own formula (the user's handwritten note, 2026-11-27):
//   total weight per piece = (PW + RW / cavity) / 1000 kg; + 10% allowance; x Target = kilo the plan consumes; + 2 kg tolerance (was 5; the user 2026-12-03: "palagi daw yun may +2").
// Done for each number of the Target ("30 000 / 55 000" -> two amounts; CONT has no number), rounded UP to a whole kg, and the
// calculation is written under Mats while the Target is typed. Only the typed Mold #'s OWN PW / RW count: each mold has its
// own (the user, 2026-11-27: CLUMPTUBE #2 got 16 KGS from #1's weights, the plan says 25), so a mold without them is typed
// by hand; with no Mold # typed, a part with a single mold uses it. Computed Mats is read only.
const MATS_ALLOWANCE = 0.10;
const MATS_TOLERANCE_KG = 2;
const MATS_CALC_SHOW_MS = 10000;
function autoMats(target, kls, mold, weights, note) {
  const typed = mold.value.trim() === '' ? null : Number(mold.value);
  const molds = Object.keys(weights ?? {});
  const w = typed !== null ? weights?.[typed] ?? null : (molds.length === 1 ? weights[molds[0]] : null);
  kls.readOnly = Boolean(w);
  kls.title = w ? 'Computed from the Target' : '';
  if (note) { clearTimeout(note.hideTimer); note.textContent = ''; note.hidden = !w && weights === undefined; } // undefined = no part picked: nothing to say
  if (!w) {
    kls.readOnly = false;
    if (kls.dataset.auto !== undefined && kls.value === kls.dataset.auto) kls.value = ''; // a computed value no longer valid
    delete kls.dataset.auto;
    const list = molds.map((m) => '#' + m).join(', ');
    // no weights at all is said under the chosen part the moment it is picked (setPart); here only the mold cases
    if (note && weights !== undefined && molds.length) el('span', 'mats-none', typed === null ? `Type the Mold # to compute Mats (molds with PW / RW: ${list}).`
      : `Mold #${typed} needs all three of Cavity, PW and RW in the Masterlist (only ${list} has them). Fill the missing one on Plan → Masterlist, or type Mats by hand.`, note);
    return;
  }
  const piece = (w.pw + w.rw / w.cavity) / 1000; // kg
  const allowed = piece * (1 + MATS_ALLOWANCE);
  const pcs = (target.value.match(/\d[\d ]*\d|\d/g) ?? []).map((n) => Number(n.replace(/ /g, '')));
  const kilo = pcs.map((p) => allowed * p + MATS_TOLERANCE_KG);
  const kg = kilo.map((x) => Math.ceil(Math.round(x * 100) / 100)); // round to 0.01 first: no 15.000000001 -> 16
  if (kg.length) {
    kls.value = kls.dataset.auto = formatKls(kg.join('/'));
  } else { // no number in the Target (CONT): nothing to compute, so Mats is typed by hand
    kls.readOnly = false;
    if (kls.dataset.auto !== undefined && kls.value === kls.dataset.auto) kls.value = '';
    delete kls.dataset.auto;
  }
  if (!note) return;
  // written the way the user's note works it out: PW and RW (per shot) each ÷ 1000 to kg, RW ÷ cavity, then added
  const kg6 = (x) => +x.toFixed(6);
  el('span', undefined, `PW = ${w.pw} g ÷ 1000 = ${kg6(w.pw / 1000)} kg`, note);
  el('span', undefined, `RW = (${w.rw} g/shot ÷ 1000) ÷ ${w.cavity} cavity = ${kg6(w.rw / 1000 / w.cavity)} kg`, note);
  el('span', undefined, `Total weight = PW + RW = ${kg6(piece)} kg`, note);
  el('span', undefined, `Total weight + ${MATS_ALLOWANCE * 100}% allowance = ${kg6(allowed)} kg`, note);
  pcs.forEach((p, i) => el('span', undefined, `× ${p.toLocaleString('en-US')} pcs = ${(allowed * p).toFixed(2)} kg + ${MATS_TOLERANCE_KG} kg tolerance = ${kilo[i].toFixed(2)} kg → ${kg[i]} KGS`, note));
  if (!pcs.length) { el('span', 'mats-none', 'No number in the Target: type it to compute Mats, or type Mats by hand.', note); return; }
  // the worked-out calculation shows for 10 s after the last change, then hides (the user 2026-11-28); a warning stays
  note.hideTimer = setTimeout(() => { note.hidden = true; }, MATS_CALC_SHOW_MS);
}
function capsField(input, format) {
  input.autocapitalize = 'characters'; // a phone keyboard opens in capitals
  input.addEventListener('input', () => {
    const at = input.selectionStart;
    input.value = input.value.toUpperCase();
    input.setSelectionRange(at, at);
  });
  input.addEventListener('blur', () => { input.value = format(input.value); });
}

const kgText = (kls) => formatKls(kls ?? ''); // runs saved before the format show the same way

function renderItems() {
  const box = $('machine_items');
  box.textContent = '';
  if (!machine) return; // no machine picked yet
  if (!machine.items.length) el('p', 'text-sm text-muted', 'No plan for this machine yet.', box);
  const canMove = !data?.read_only && machine.items.length > 1 && !editing; // drag the runs into order (the user, 2026-12-02, option A)
  machine.items.forEach((item, index) => {
    const row = el('div', 'modal-item', undefined, box);
    if (canMove) {
      row.dataset.id = item.id;
      const grip = el('button', 'run-grip', undefined, row);
      grip.type = 'button';
      grip.setAttribute('aria-label', `Move run ${index + 1}: drag it, or use the up and down arrow keys`);
      grip.title = 'Drag to change the order';
      grip.innerHTML = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>';
      grip.addEventListener('pointerdown', () => { row.draggable = true; }); // only the handle starts a drag, so text stays selectable
      grip.addEventListener('pointerup', () => { row.draggable = false; });
      grip.addEventListener('keydown', (e) => {
        const to = index + (e.key === 'ArrowUp' ? -1 : e.key === 'ArrowDown' ? 1 : 0);
        if (to === index || to < 0 || to >= machine.items.length) return;
        e.preventDefault();
        const ids = machine.items.map((i) => i.id);
        [ids[index], ids[to]] = [ids[to], ids[index]];
        saveOrder(ids, item.id);
      });
    }
    const text = el('div', 'item-body', undefined, row);
    if (machine.items.length > 1) el('p', 'text-xs text-muted', `Run ${index + 1}`, text); // runs go one after another
    const st = statusOf(item.status);
    if (st) {
      const chip = el('span', 'status-chip', undefined, text);
      if (item.critical) el('span', 'status-star', '★ ', chip).setAttribute('aria-hidden', 'true'); // CRITICAL status or ★ Critical
      chip.append(st.name);
      chip.style.background = st.color;
    }
    if (item.draft) el('p', 'part-draft text-xs', 'Not saved · copied, not on the Board yet', text);
    if (item.priority) el('span', 'priority-dot', String(item.priority), text).setAttribute('aria-label', `Priority ${item.priority}`); // the Excel's blue circle
    if (item.circled) el('span', 'circle-mark', undefined, text).setAttribute('aria-label', 'Circled on the sheet'); // the red ring of the Circle button
    // A part not registered for this machine waits for an admin (Settings -> Approvals) before it reaches the Dashboard,
    // the Scanner and the Excel (the user, 2026-11-19).
    if (item.registered === false) {
      el('p', 'part-unreg text-xs', {
        rejected: `✗ Rejected · not registered on ${code}, so it is not on the Dashboard`,
        pending: '⚠ Waiting for an admin\'s approval · not on the Dashboard yet',
      }[item.approval] ?? `⚠ Not registered on ${code} · not on the Dashboard · Edit and save it to send it for approval`, text);
    }
    const fields = el('dl', 'item-fields', undefined, text);
    const fieldRows = [['Name', item.part_name], ['Part Code', item.part_code ? item.part_code + (item.mold ? ' #' + item.mold : '') : null], ['Material', item.material], ['Material ID', item.resin ?? (item.part_code ? 'No matching material name' : '—')]];
    if (editing !== item.id) fieldRows.push(['Target', formatTarget(item.target ?? '')], ['Mats (kls)', kgText(item.kls)]);
    for (const [label, value] of fieldRows) {
      el('dt', 'text-xs text-muted', label, fields);
      el('dd', 'text-sm', value || '—', fields);
    }
    if ((item.ran_before || item.planned_before) && editing !== item.id) { // "Last shift" under Mats, like the Board (the user, 2026-12-11)
      el('dt', 'text-xs text-muted', 'Last shift', fields);
      el('span', item.ran_before ? 'ran-chip' : 'ran-chip is-not-run', item.ran_before ? `Running · ${Number(item.ran_before).toLocaleString('en-US')} pcs` : 'Planned · did not run', el('dd', 'text-sm', undefined, fields));
    }
    if (editing === item.id) renderEdit(text, item);
    if (data?.read_only) return; // an ended shift: seen, never changed (the user, 2026-11-19, 2026-12-14)
    const actions = el('div', 'item-actions', undefined, row);
    if (editing !== item.id) {
      const edit = el('button', 'btn btn-outline btn-sm', 'Edit', actions);
      edit.type = 'button';
      edit.addEventListener('click', () => { editing = item.id; renderItems(); });
    }
    const remove = el('button', 'btn btn-outline btn-sm', 'Remove', actions);
    remove.type = 'button';
    remove.addEventListener('click', async () => {
      const { status, data: res } = await call(root.dataset.removeUrl, { id: item.id });
      if (status === 200) load();
      else showError(lockedText(res) ?? 'Could not remove it. Reload the page and try again.');
    });
  });
}

// The fields of a saved run the planner may change; the part itself stays (remove the run and add it again to change it).
function renderEdit(parent, item) {
  if (editKept?.id === item.id) { item = { ...item, ...editKept.values }; editKept = null; } // back from another page: what was typed
  const form = el('div', 'edit-run', undefined, parent);
  const inputs = {};
  for (const [key, label, value, max] of [['mold', 'Mold #', item.mold, 10], ['target', 'Target', item.target, 100], ['kls', 'Mats (kls)', item.kls, 50]]) {
    const id = `edit_${key}`;
    el('label', 'text-xs text-muted', label, form).htmlFor = id;
    inputs[key] = el('input', 'input', undefined, form);
    Object.assign(inputs[key], { id, value: value ?? '', maxLength: max });
    if (key === 'mold') Object.assign(inputs[key], { type: 'number', min: 0, step: 1, inputMode: 'numeric', value: String(value ?? '').replace(/^#\s*/, '') }); // up / down like the add form (2026-11-26); an old "#3" shows as 3
  }
  capsField(inputs.target, formatTarget);
  capsField(inputs.kls, formatKls);
  const note = el('p', 'mats-calc text-xs text-muted', undefined, form);
  note.hidden = true;
  for (const key of ['target', 'mold']) inputs[key].addEventListener('input', () => autoMats(inputs.target, inputs.kls, inputs.mold, item.part_code ? item.weights : undefined, note));
  if (item.part_code) autoMats(inputs.target, inputs.kls, inputs.mold, item.weights, note); // the formula (or why not) from the start
  if (item.part_code && !item.weights) noWeights(item.part_code, item.mold, 'p', form);
  const pair = el('div', 'status-row', undefined, form); // status wide, priority narrow, side by side (the user, 2026-11-20)
  const left = el('div', undefined, undefined, pair);
  const right = el('div', undefined, undefined, pair);
  el('label', 'text-xs text-muted', 'Status', left).htmlFor = 'edit_status';
  const select = el('select', 'input status-select', undefined, left);
  select.id = 'edit_status';
  fillStatus(select, item.status);
  el('label', 'text-xs text-muted', 'Priority', right).htmlFor = 'edit_priority';
  const priority = el('select', 'input', undefined, right);
  priority.id = 'edit_priority';
  fillPriority(priority, item.priority);
  const marks = el('div', 'crit-cell mark-group', undefined, pair); // ★ Critical + Circle, one group (option B, 2026-12-03)
  marks.setAttribute('role', 'group');
  marks.setAttribute('aria-label', 'Marks');
  const critical = el('button', undefined, undefined, marks);
  const circled = el('button', undefined, undefined, marks);
  critical.id = 'edit_critical';
  circled.id = 'edit_circled';
  circleButton(circled, item.circled);
  criticalButton(critical, select, item.critical_flag);
  const row = el('div', 'machine-actions', undefined, form);
  const cancel = el('button', 'btn btn-outline btn-sm', 'Cancel', row);
  const save = el('button', 'btn btn-sm', 'Save changes', row);
  cancel.type = save.type = 'button';
  cancel.addEventListener('click', () => { editing = 0; renderItems(); });
  save.addEventListener('click', async () => {
    if (!select.value) { showError('Choose the status of this run.'); return; } // required (the user, 2026-11-19)
    const { status, data: res } = await call(root.dataset.updateUrl, { id: item.id, mold: inputs.mold.value, target: formatTarget(inputs.target.value), kls: formatKls(inputs.kls.value), status: select.value, priority: priority.value, critical: critical.critical(), circled: circled.circled() });
    if (status === 200) { editing = 0; load(); } else showError(lockedText(res) ?? 'Could not save the changes. Reload the page and try again.');
  });
}

const plannedIn = (line) => line.machines.filter((m) => m.items.length).length;
const draftsOf = (m) => m.items.filter((i) => i.draft).length; // copied runs not saved yet (option B, 2026-12-07)
const draftsIn = (line) => line.machines.reduce((n, m) => n + draftsOf(m), 0);
const initials = (name) => name.split(/\s+/).filter(Boolean).map((w) => w[0]).join('').slice(0, 2).toUpperCase();

// Left: the lines, with the Teams active-row look (the user 2026-11-28): planned machines out of all, and the initials of
// the planners on that line now; a click opens the line's tiles.
function renderLines() {
  const list = $('line_list');
  list.textContent = '';
  for (const line of data.lines) {
    const b = el('button', 'teams-item', undefined, el('li', undefined, undefined, list));
    b.type = 'button';
    if (line.name === lineName) b.setAttribute('aria-current', 'true');
    el('span', plannedIn(line) ? 'teams-dot is-planned' : 'teams-dot', undefined, b).setAttribute('aria-hidden', 'true');
    const text = el('span', 'teams-text', undefined, b);
    el('span', 'teams-code', line.name, text);
    el('span', 'teams-sub', `${plannedIn(line)} of ${line.machines.length} planned`, text);
    if (draftsIn(line)) el('span', 'teams-sub is-draft', `${draftsIn(line)} not saved`, text);
    const people = data.presence?.[line.name] ?? [];
    if (people.length) { // one circle per planner on the line, up to 3, then "+N" (the user 2026-11-28: they ran together in one pill)
      const box = el('span', 'teams-people', undefined, b);
      box.setAttribute('aria-label', `On this line: ${people.map((p) => p.name).join(', ')}`);
      for (const p of people.slice(0, 3)) el('span', 'teams-avatar', initials(p.name), box).title = p.name;
      if (people.length > 3) el('span', 'teams-avatar is-more', `+${people.length - 3}`, box).title = people.slice(3).map((p) => p.name).join(', ');
    }
    b.addEventListener('click', () => openLine(line.name));
  }
}

// Middle: the open line's machines as tiles (blue = planned, with its first run and Mats); a click picks the machine.
function renderTiles() {
  const line = data.lines.find((l) => l.name === lineName);
  $('line_title').textContent = lineName;
  $('line_sum').textContent = `· ${line.machines.length} machines · ${plannedIn(line)} planned`;
  const box = $('machine_tiles');
  box.textContent = '';
  for (const m of line.machines) {
    const t = el('button', 'plan-tile', undefined, box);
    t.type = 'button';
    t.dataset.status = m.items.length ? 'planned' : 'noplan';
    if (m.code === code) t.setAttribute('aria-current', 'true');
    el('span', 'plan-tile-code', m.code + (m.items.length > 1 ? ` · ${m.items.length} runs` : ''), t);
    if (m.items.length) el('span', 'plan-tile-pulse', undefined, t).setAttribute('aria-hidden', 'true'); // planned: a green pulsing dot, no text (the user 2026-11-28)
    if (draftsOf(m)) { t.dataset.draft = '1'; el('span', 'plan-tile-sub is-draft', 'Not saved', t); }
    t.setAttribute('aria-label', `${m.code}: ${m.items.length ? `${m.items.length} run${m.items.length > 1 ? 's' : ''} planned` : 'no plan'}${draftsOf(m) ? ', not saved' : ''}`);
    t.addEventListener('click', () => { openMachine(m.code); openAdd(); });
  }
  renderDraftBar(line);
}

// The amber bar above the tiles while the line has copied runs not on the Board yet (option B, the user 2026-12-07).
function renderDraftBar(line) {
  const here = draftsIn(line);
  const all = data.lines.reduce((n, l) => n + draftsIn(l), 0);
  $('draft_bar').hidden = !all || !!data.read_only;
  $('draft_text').textContent = here
    ? `${here} copied run${here > 1 ? 's' : ''} on ${line.name} ${here > 1 ? 'are' : 'is'} not on the Board yet. Check ${here > 1 ? 'them' : 'it'}, then save.`
    : `${all} copied run${all > 1 ? 's' : ''} on other lines ${all > 1 ? 'are' : 'is'} not on the Board yet.`;
  $('draft_save_line').hidden = !here;
  $('draft_save_line').textContent = `Save ${line.name}`;
  const removeBtn = $('line_remove'); // Remove Line N beside Copy: only the line's copied runs not saved yet (the user, 2026-12-16)
  if (removeBtn) {
    removeBtn.hidden = !here || !!data.read_only;
    removeBtn.textContent = `Remove ${line.name}`;
  }
}

// An iPhone-style alert (the user, 2026-12-09): fades and scales in and out (ease-in-out), Esc or Keep closes it.
function askRemove(title, text, yes = 'Remove', no = 'Keep', danger = true) {
  const box = $('cancel_dialog');
  $('cancel_title').textContent = title;
  $('cancel_text').textContent = text;
  $('cancel_yes').textContent = yes;
  $('cancel_no').textContent = no ?? '';
  $('cancel_no').hidden = no === null; // no = null: a notice with one OK button
  $('cancel_yes').parentElement.classList.toggle('is-single', no === null);
  $('cancel_yes').classList.toggle('is-danger', danger);
  return new Promise((resolve) => {
    const done = (yes) => {
      box.classList.remove('is-open');
      setTimeout(() => { box.close(); resolve(yes); }, matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 220);
    };
    $('cancel_yes').onclick = () => done(true);
    $('cancel_no').onclick = () => done(false);
    box.oncancel = (e) => { e.preventDefault(); done(false); };
    box.onclick = (e) => { if (e.target === box) done(false); }; // a tap on the dim area
    box.showModal();
    requestAnimationFrame(() => box.classList.add('is-open'));
    (no === null ? $('cancel_yes') : $('cancel_no')).focus();
  });
}
async function saveDrafts(button, line, cancel = false) {
  if (cancel) {
    const n = draftsIn(data.lines.find((l) => l.name === line));
    if (!await askRemove(`Remove ${n} copied run${n > 1 ? 's' : ''}?`, `${n > 1 ? 'They are' : 'It is'} on ${line} and not on the Board yet. This cannot be undone.`)) return;
  }
  button.disabled = true;
  const { status } = await call(root.dataset.saveLineUrl, { line, shown: root.dataset.shown, cancel }); // 409 = another tab picked another shift
  button.disabled = false;
  if (status === 200) load();
  else $('draft_text').textContent = status === 409 // said in the bar itself: #plan_error is hidden while no machine is picked
    ? `${cancel ? 'Not removed' : 'Not saved'}: the shift changed in another tab. Reload the page, check the shift, then try again.`
    : `${cancel ? 'Not removed' : 'Not saved'}. Reload the page and try again.`;
}
$('draft_save_line').addEventListener('click', (e) => saveDrafts(e.currentTarget, lineName));
$('line_remove')?.addEventListener('click', (e) => saveDrafts(e.currentTarget, lineName, true));

// Top bar: the OTHER planners on the open line now ("Also here", option C 2026-11-23). The line's last edit is still
// recorded (plan_line_edits, the sign-off uses it) but not shown here (the user 2026-11-28).
function renderActivity() {
  const bar = $('plan_activity');
  bar.textContent = '';
  const others = (data.presence?.[lineName] ?? []).filter((p) => !p.me);
  bar.hidden = !others.length; // only "Also here" (other planners on this line now); no "Last edit" line (the user 2026-11-28)
  // first name only, the full name on hover (the user, 2026-12-01: "Monyna" instead of "Monyna Margaret M. Dela Cruz")
  if (others.length) el('span', undefined, `Also here: ${others.map((p) => p.name.trim().split(/\s+/)[0] + (p.machine ? ` · on ${p.machine}` : '')).join(', ')}`, bar).title = others.map((p) => p.name).join(', ');
}

function openLine(name) {
  lineName = name;
  try { localStorage.setItem(LINE_KEY, name); } catch { /* not remembered, still works */ }
  siblings = data.lines.find((l) => l.name === name).machines;
  if (!siblings.some((m) => m.code === code)) { code = ''; editing = 0; resetForm(); }
  machine = siblings.find((m) => m.code === code) ?? null;
  render();
  beat();
}

// Add a run is a drawer from the right (the user 2026-12-15): a machine tile opens it (the table of runs keeps the rest of
// the width and stays readable, no dim); Save keeps it open for the next run; ×, Done and Esc close it.
function openAdd() {
  if (!machine || data?.read_only) return;
  document.documentElement.style.setProperty('--drawer-top', (document.querySelector('.arc-header')?.getBoundingClientRect().bottom ?? 0) + 'px'); // under the header, so the bell stays in reach
  $('add_panel').inert = false;
  root.classList.add('add-open');
}
function closeAdd() {
  root.classList.remove('add-open');
  $('add_panel').inert = true;
}
$('add_close').addEventListener('click', closeAdd);
$('add_done').addEventListener('click', closeAdd);
document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && root.classList.contains('add-open') && !document.querySelector('dialog[open]')) closeAdd(); });

function openMachine(c) {
  if (c !== code) { editing = 0; resetForm(); }
  code = c;
  machine = siblings.find((m) => m.code === code) ?? null;
  history.replaceState(null, '', `${root.dataset.planUrl}?code=${encodeURIComponent(code)}`); // a reload keeps the machine
  render();
  beat();
}

function render() {
  const copyHead = $('copy_line_head'); if (copyHead) copyHead.textContent = `${lineName} only`; // the Copy menu's "Copy to" choice
  renderLines();
  renderTiles();
  renderActivity();
  $('machine_message').hidden = true;
  $('machine_title').textContent = machine ? `Machine ${machine.code}` : 'Pick a machine';
  $('machine_hint').hidden = !!machine;
  renderItems();
  $('machine_form').hidden = !machine || !!data?.read_only; // no add form before a machine is picked, or on an ended shift
  $('add_hint').hidden = !$('machine_form').hidden; // the panel stays; before a machine is picked (or on an ended shift) it says why there is no form
  $('add_hint').textContent = data?.read_only ? 'Past shift · read only: no runs can be added.' : 'Add a run: pick a machine first.';
  if (machine) $('form_title').textContent = machine.items.length ? 'Add another run' : 'Add a run';
}

async function load() {
  const { status, data: res } = await call(root.dataset.url);
  if (status !== 200 || !res?.ok) {
    $('machine_message').textContent = 'Could not load the plan. Reload the page and try again.';
    return;
  }
  data = res;
  let remembered = '';
  try { remembered = localStorage.getItem(LINE_KEY) ?? ''; } catch { /* no storage */ }
  const line = data.lines.find((l) => l.machines.some((m) => m.code === code)) ?? data.lines.find((l) => l.name === (lineName || remembered)) ?? data.lines[0];
  lineName = line.name;
  siblings = line.machines;
  machine = siblings.find((m) => m.code === code) ?? null;
  if (!machine) code = '';
  if (!$('status').options.length) fillStatus($('status'), '');
  if (!$('priority').nextElementSibling?.classList.contains('status-pick')) fillPriority($('priority'), '');
  if (!$('critical').critical) criticalButton($('critical'), $('status'), false);
  if (!$('circled').circled) circleButton($('circled'), false);
  render();
}

// Type to filter, or open the field to browse the list (the server returns the first 50 parts by code).
function searchParts(delay) {
  clearTimeout(searchTimer);
  const q = $('part_q').value.trim();
  const box = $('part_results');
  searchTimer = setTimeout(async () => {
    const { data: res } = await call(`${root.dataset.partsUrl}?q=${encodeURIComponent(q)}&machine=${encodeURIComponent(code)}`);
    if ($('part_q').value.trim() !== q) return; // a newer search is running
    box.textContent = '';
    box.hidden = false;
    if (!res?.ok || !res.parts.length) { el('p', 'text-xs text-muted', 'No part found.', box); return; }
    for (const p of res.parts) {
      const b = el('button', 'part-result', undefined, box);
      b.type = 'button';
      // registered for this machine first; the others are still allowed, flagged (option A, the user, 2026-11-19); the tag
      // sits at the right end of the code and name line (the user's request)
      const line = el('span', 'part-line text-sm', undefined, b);
      el('span', undefined, `${p.code} · ${p.name}`, line);
      if (p.registered !== null && p.registered !== undefined) el('span', p.registered ? 'part-tag is-reg' : 'part-tag is-unreg', p.registered ? '✓ Registered' : `⚠ Not registered on ${code}`, line);
      const info = el('span', 'text-xs text-muted', `${p.material || 'no material'} · Material ID: ${p.resin ?? 'no matching material name'}`, b);
      if (!p.weights) el('span', 'part-warn', ' · ⚠ No Cavity / PW / RW', info); // the same warning in the list, before it is picked
      b.addEventListener('click', () => { setPart(p); box.hidden = true; $('part_q').value = ''; fillMats(); });
    }
  }, delay);
}

$('part_q').addEventListener('input', () => searchParts(250));
$('part_q').addEventListener('focus', () => searchParts(0));
$('part_q').addEventListener('click', () => { if ($('part_results').hidden) searchParts(0); });
document.addEventListener('click', (event) => { if (!event.target.closest('#part_q, #part_results')) $('part_results').hidden = true; });

capsField($('target'), formatTarget);
capsField($('kls'), formatKls);
const fillMats = () => autoMats($('target'), $('kls'), $('mold'), part?.weights, $('kls_calc'));
for (const id of ['target', 'mold']) $(id).addEventListener('input', fillMats);
$('mold').addEventListener('input', () => { $('mold').value = $('mold').value.replace(/\D/g, ''); moldNote(); fillMats(); showMolds(); });
$('mold').addEventListener('focus', () => { if (moldOptions().length > 1) showMolds(true); });
$('mold_btn').addEventListener('click', () => { if ($('mold_list').hidden) showMolds(true); else hideMolds(); });
document.addEventListener('click', (e) => { if (!e.target.closest('.mold-pick')) hideMolds(); });
document.querySelector('.mold-pick').addEventListener('keydown', (e) => { if (e.key === 'Escape') hideMolds(); });
document.querySelector('.mold-pick').addEventListener('focusout', (e) => { if (e.relatedTarget && !e.relatedTarget.closest('.mold-pick')) hideMolds(); });

$('machine_form').addEventListener('submit',async (event) => {
  event.preventDefault();
  if (!$('status').value) { showError('Choose the status of this run.'); return; } // required (the user, 2026-11-19)
  showError('');
  const { status, data: res } = await call(root.dataset.itemUrl, { shown: root.dataset.shown, machine: code, part_code: part?.code ?? null, extra: part?.extra ?? null, target: formatTarget($('target').value), kls: formatKls($('kls').value), status: $('status').value, mold: $('mold').value, priority: $('priority').value, critical: $('critical').critical(), circled: $('circled').circled() });
  if (status === 200 && res?.ok) {
    resetForm(); // stay on the machine: the planner may add another run
    load();
  } else {
    showError(status === 400 ? 'Session expired. Reload the page.' : lockedText(res) ?? 'Could not add it. Pick the part again.');
  }
});

// The kept machine and Edit belong to one shift: on another shift (or a machine picked in the address) they are dropped.
function restoreOpen() {
  if (!kept) return;
  if (kept.day !== data?.day && !root.dataset.code && code === kept.code) { code = ''; machine = null; render(); }
  if (kept.day === data?.day && editKept && machine?.items.some((i) => i.id === editKept.id) && !data?.read_only) { editing = editKept.id; renderItems(); } else editKept = null;
}
load().then(restoreOpen).then(restoreDraft).then(beat);
addEventListener('pagehide', () => {
  if (!code || !data) return;
  keepDraft(); // a new run with a part picked, not saved yet
  const v = (id) => $(id)?.value ?? '';
  const edit = editing && $('edit_status') ? { id: editing, values: { mold: v('edit_mold'), target: v('edit_target'), kls: v('edit_kls'), status: v('edit_status'), priority: v('edit_priority'), critical_flag: $('edit_critical').critical(), circled: $('edit_circled').circled() } } : null;
  try { localStorage.setItem(OPEN_KEY, JSON.stringify({ code, day: data.day, edit })); } catch { /* not kept, still works */ }
});

// "I am on this line / machine" every 20 s while the page is in front (option C, the user 2026-11-23); the answer redraws
// the initials and the last edit. shortcut: leaving sends nothing, the initials go after 60 s (PlannerActivity::FRESH_SECONDS).
// A minimized or background page keeps beating for 10 minutes (browsers slow it to about once a minute), so the person stays
// on the line while they check something else (the user, 2026-12-09: presence disappears when minimized); then they are away.
let hiddenSince = 0;
async function beat() {
  if (!data) return;
  if (document.hidden) { hiddenSince ||= Date.now(); if (Date.now() - hiddenSince > 600000) return; } else hiddenSince = 0;
  try {
    const res = await fetch(root.dataset.presenceUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': root.dataset.token }, body: JSON.stringify({ line: lineName, machine: code || null }) });
    const body = await res.json();
    if (!body?.ok) return;
    data.presence = body.presence;
    data.last_edits = body.last_edits;
    renderLines();
    renderActivity();
  } catch { /* offline for a moment: the next beat tries again */ }
}

// The date and Day / Night in the top bar reload the page on that shift (the user, 2026-11-19).
for (const form of document.querySelectorAll('form[data-autosubmit]')) form.addEventListener('change', () => form.submit());
// Copy all: a second click while it is saving would copy nothing new, but is not sent at all. (Not `disabled` on the
// pressed button: a disabled submitter drops its name=from value.)
for (const form of document.querySelectorAll('form[data-once]')) {
  form.addEventListener('submit', (e) => { if (form.dataset.sent) e.preventDefault(); form.dataset.sent = '1'; });
}
// The Copy result is a toast now, not a banner (the user, 2026-12-09): it slides up from the bottom (ease-in-out) and a
// green one goes away after 8 s; an amber or red one stays until it is tapped, it asks for action.
const flash = document.querySelector('.plan-flash .alert');
if (flash) {
  const type = flash.dataset.type;
  const toast = el('div', `toast is-${type}`, flash.querySelector('[data-alert-message]').textContent, document.body);
  toast.setAttribute('role', 'status');
  flash.parentElement.remove();
  const hide = () => { toast.classList.remove('is-open'); setTimeout(() => toast.remove(), 260); };
  toast.addEventListener('click', hide);
  requestAnimationFrame(() => requestAnimationFrame(() => toast.classList.add('is-open')));
  if (type === 'success') setTimeout(hide, 8000);
}// The Copy all menu (option A, 2026-12-08): the header account menu's open / close rules.
const copyBtn = $('copy_btn'), copyMenu = $('copy_menu');
if (copyBtn) {
  // Copy: the open line ("per line para hindi magkamali", 2026-12-09) or every line (Copy all back, the user 2026-12-10)
  const copyForm = copyBtn.closest('form');
  let confirmed = false;
  copyForm.addEventListener('submit', async (e) => {
    if (confirmed) { confirmed = false; return; }
    e.preventDefault();
    delete copyForm.dataset.sent; // the data-once guard already ran: let the confirmed submit through
    const pick = e.submitter, f = copyForm.elements;
    const all = f.scope.value === 'all';
    const where = all ? 'every line' : lineName;
    f.line.value = all ? '' : lineName;
    const { from_date: date, from_shift: shift } = f; // "Pick a date" (Settings -> General, the user 2026-12-14)
    const from = f.from.value === 'pick'
      ? `From the ${shift.selectedOptions[0].text} · ${new Date(`${date.value}T00:00`).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' })}`
      : `From the ${copyForm.querySelector('[name="from"]:checked').closest('label').textContent.trim()}`;
    if (!pick || !await askRemove(all ? 'Copy all lines?' : `Copy ${lineName}?`, `${from}. Runs already on ${where} are skipped. The copied runs stay unsaved until you save each line.`, 'Copy', 'Cancel', false)) return;
    confirmed = true;
    copyForm.requestSubmit(pick);
  });
  const goText = () => { $('copy_go').textContent = copyForm.elements.scope.value === 'all' ? 'Copy all lines' : `Copy ${lineName}`; };
  copyForm.addEventListener('change', goText);
  const toggleCopy = (open) => {
    copyMenu.hidden = !open;
    if (open) goText(); // the open line may have changed
    copyBtn.setAttribute('aria-expanded', String(open));
    const r = copyBtn.getBoundingClientRect(); // fixed under the button: the line's card scrolls and would cut the menu
    if (open) Object.assign(copyMenu.style, { position: 'fixed', top: `${r.bottom + 8}px`, right: `${document.documentElement.clientWidth - r.right}px`, maxHeight: `calc(100dvh - ${r.bottom + 16}px)`, overflowY: 'auto' });
  };
  document.addEventListener('scroll', (e) => { if (!copyMenu.hidden && !copyMenu.contains(e.target)) toggleCopy(false); }, true);
  copyBtn.addEventListener('click', () => toggleCopy(copyMenu.hidden));
  document.addEventListener('click', (e) => { if (!copyMenu.hidden && !e.target.closest('.copy-menu')) toggleCopy(false); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !copyMenu.hidden) { toggleCopy(false); copyBtn.focus(); } });
}
setInterval(beat, 20000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) beat(); });

// The alerts bell on the Plan page (option A, the user 2026-12-01: the Dashboard's bell look, its list opens by itself
// when a NEW alert comes). Data: this shift's alert history from the board JSON (ScanService::alerts, newest first).
// "New" = after the newest alert this browser already showed (localStorage), so a reload does not open it again.
const bell = $('alert_bell');
const bellMenu = $('alert_menu');
const BELL_KEY = 'plan_board_bell_seen';
const BELL_AGAIN_KEY = 'plan_board_bell_again'; // when the list last opened by itself (ms), for Alert again
const BELL_URL = root.dataset.url.replace(/planner\/data.*$/, 'dashboard/board');
const bellRows = (a) => a.kind === 'over' ? [['Max', a.max, a.produced, 'pcs']]
  : a.kind === 'noscan' ? [['Produced', a.produced, 'No scan', 'pcs']]
    : a.kind === 'kg' ? [['Max', `${a.max} kg`, `${a.kg} kg`]]
    : a.kind === 'stock' ? [[a.form, `Had ${a.before} kg`, `Took ${a.kg} kg`]] // Not enough stock (2026-12-04)
      : [[a.part_label === 'Mold' ? 'Mold' : 'Part', a.plan_code ?? '—', a.part_code ?? '—', a.part_bad], ['Mat.', a.plan_material ?? '—', a.material, a.material_bad]];
const bellTitle = (a) => ({ over: 'Over produced', noscan: 'No material scanned', kg: 'Over Kg', stock: 'Not enough stock' })[a.kind] ?? 'Different from plan';
function setBell(open) {
  bellMenu.hidden = !open;
  bell.setAttribute('aria-expanded', String(open));
}
const bellFilters = el('div', 'bell-filters');
const bellFilter = { kind: 'all', line: 'all' };
async function loadBell() {
  if (!bell) return;
  let board;
  try { board = (await call(BELL_URL)).data; } catch { return; } // offline: the next round tries again
  const alerts = board?.alerts ?? [];
  let seen = '';
  try { seen = localStorage.getItem(BELL_KEY) ?? ''; } catch { /* fine */ }
  const newest = alerts[0]?.scanned_at ?? '';
  const fresh = alerts.filter((a) => a.scanned_at > seen);
  const dot = bell.querySelector('.bell-dot');
  dot.hidden = !alerts.length;
  dot.textContent = String(alerts.length);
  bell.setAttribute('aria-label', alerts.length ? `${alerts.length} ${alerts.length === 1 ? 'alert' : 'alerts'}` : 'No alerts');
  if (bellMenu.contains(document.activeElement) && document.activeElement.tagName === 'SELECT') return; // a dropdown is open: the next round redraws
  const keep = bellMenu.scrollTop;
  bellMenu.textContent = '';
  const head = el('div', 'bell-head', undefined, bellMenu);
  el('span', undefined, 'Alerts', head);
  if (alerts.length) el('b', 'bell-count', String(alerts.length), head);
  if (!alerts.length) el('p', 'text-sm text-muted bell-empty', 'No alerts this shift.', bellMenu);
  bellMenu.append(bellFilters);
  const shown = filterAlerts(bellFilters, alerts, kindsOf, bellFilter, loadBell);
  for (const a of shown) {
    const amber = a.kind === 'over' || a.kind === 'noscan' || a.kind === 'stock';
    const item = el('button', `bell-item${amber ? ' is-over' : ''}${fresh.includes(a) ? ' is-new' : ''}`, undefined, bellMenu);
    item.type = 'button';
    const top = el('span', 'bell-top', undefined, item);
    el('b', 'bell-code', a.machine, top);
    el('span', 'text-xs text-muted', [a.line, a.time, bellTitle(a)].join(' · '), top);
    const rows = el('span', 'bell-rows', undefined, item);
    for (const [key, plan, scan, bad] of bellRows(a)) {
      el('span', 'bell-key', key, rows);
      el('span', undefined, String(plan), rows);
      el('span', bad === false ? undefined : amber ? 'is-over' : 'is-bad', String(scan), rows);
    }
    if (a.by) el('span', 'text-xs text-muted', `By ${a.by}`, item);
    item.addEventListener('click', () => { // open that machine on the Plan
      setBell(false);
      if (data?.lines.some((l) => l.name === a.line)) { openLine(a.line); if (siblings.some((m) => m.code === a.machine)) openMachine(a.machine); }
    });
  }
  requestAnimationFrame(() => { bellMenu.scrollTop = keep; });
  // Alert again (Settings, 2026-12-01): a machine still different from plan (the board's own rule) opens the list again
  // once the chosen minutes passed since it last opened by itself
  const stillWrong = (board?.lines ?? []).some((l) => l.machines.some((m) => (m.items.length > 1 ? m.items.some((i) => i.run_scan?.why) : m.status === 'wrong')));
  let lastOpen = 0;
  try { lastOpen = Number(localStorage.getItem(BELL_AGAIN_KEY)) || 0; } catch { /* fine */ }
  const again = board?.alert_again > 0 && stillWrong && Date.now() - lastOpen >= board.alert_again * 60000;
  if (fresh.length || again) {
    setBell(true); // a new alert (or one still not fixed): the list opens by itself
    ringBell(bell);
    closeBellLater();
    try { localStorage.setItem(BELL_KEY, newest); localStorage.setItem(BELL_AGAIN_KEY, String(Date.now())); } catch { /* opens again after a reload, still works */ }
  }
}
// A list the bell opened by itself closes after 30 s, but not while the mouse or the keyboard focus is in it (the user 2026-12-04).
let bellTimer;
function closeBellLater() {
  clearTimeout(bellTimer);
  bellTimer = setTimeout(function tryClose() {
    if (bellMenu.hidden) return;
    if (bellMenu.matches(':hover, :focus-within')) { bellTimer = setTimeout(tryClose, 5000); return; }
    setBell(false);
  }, 30000);
}
bell?.addEventListener('click', () => { clearTimeout(bellTimer); setBell(bellMenu.hidden); }); // opened by hand: stays open
document.addEventListener('click', (e) => { if (bell && !bellMenu.hidden && !bell.parentElement.contains(e.target)) setBell(false); });
document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && bell && !bellMenu.hidden) { setBell(false); bell.focus(); } });
loadBell();
setInterval(loadBell, 15000);

// The bell rings 3 times when a new alert comes in, then stays still (the user 2026-12-01); CSS .bell.is-ringing
function ringBell(button) {
  button.classList.remove('is-ringing');
  void button.offsetWidth; // restart the animation if it is still ringing
  button.classList.add('is-ringing');
  setTimeout(() => button.classList.remove('is-ringing'), 3700);
}

// Run order (the user, 2026-12-02, option A): drag a run by its handle, or arrow keys on the handle. Run 1 runs first,
// on the Scanner, the Dashboard and the Excel too. The server checks the ids are all the runs of this machine.
async function saveOrder(ids, focusId) {
  const { status, data: res } = await call(root.dataset.orderUrl, { ids });
  showError(status === 200 ? '' : res?.error === 'read_only' ? 'Past shift · read only: the order cannot change.' : 'The runs changed meanwhile. They are shown again; try again.');
  await load();
  if (focusId) document.querySelector(`#machine_items [data-id="${focusId}"] .run-grip`)?.focus();
}
let dragRow = null;
const runBox = $('machine_items');
runBox.addEventListener('dragstart', (e) => {
  dragRow = e.target.closest?.('.modal-item[data-id]') ?? null;
  if (!dragRow) return;
  dragRow.classList.add('is-dragging');
  e.dataTransfer.effectAllowed = 'move';
  e.dataTransfer.setData('text/plain', dragRow.dataset.id);
});
runBox.addEventListener('dragover', (e) => {
  if (!dragRow) return;
  e.preventDefault();
  const over = e.target.closest('.modal-item[data-id]');
  if (!over || over === dragRow) return;
  const box = over.getBoundingClientRect();
  over[e.clientY < box.top + box.height / 2 ? 'before' : 'after'](dragRow);
});
runBox.addEventListener('drop', (e) => e.preventDefault());
runBox.addEventListener('dragend', () => {
  if (!dragRow) return;
  dragRow.classList.remove('is-dragging');
  dragRow.draggable = false;
  dragRow = null;
  const ids = [...runBox.querySelectorAll('.modal-item[data-id]')].map((r) => Number(r.dataset.id));
  if (ids.join() !== machine.items.map((i) => i.id).join()) saveOrder(ids);
});
