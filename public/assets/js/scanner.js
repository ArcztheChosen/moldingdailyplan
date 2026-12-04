// Two steps: the machine, then the material sacks (the user, 2026-12-01: the MH scans only these; the part and mold steps
// are gone). The server decides (ScanService::checkResin picks the run by the sack and the machine's last box); this file
// only talks to it and shows the answer. Layout A (the user's choice, 2026-11-19): only the step to do now is big, the
// machine becomes a chip, its runs show as a checklist, and every answer is one result card (alert option B).
// After every sack the material stays open for the next one (many sacks a shift, 2026-11-20), after a 2 s wait.
const flow = document.querySelector('#scan-flow');
const $ = (id) => document.getElementById(id);
const cards = { machine: $('step-machine'), resin: $('step-resin') };
const inputs = { machine: $('machine_input'), resin: $('resin_input') };
const nextBtn = $('next_btn');
const changeBtn = $('change_machine');
let machine = '';
let runs = []; // the machine's runs, from the server: {run, name, target, resin, nothing, done, touched, sacks}

function el(tag, className, text, parent) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text !== undefined) node.textContent = text; // textContent only: names come from the database
  parent.append(node);
  return node;
}

// The one result card. type: ok (✓ green), bad (✗ red), warn (! orange), info (i gray). rows: plan vs scanned lines.
const MARKS = { ok: '✓', bad: '✗', warn: '!', info: 'i' };
// The MH hears it too (the user, 2026-11-26): the board's alert sound (Settings -> Alerts) when the material is different
// from plan, and when the machine has no plan. The scan itself (a key or click) lets the browser play it.
const hornSound = flow.dataset.horn ? new Audio(flow.dataset.horn) : null;
function horn() {
  if (!hornSound) return;
  hornSound.currentTime = 0;
  hornSound.play().catch(() => {}); // blocked or no file: the red card still says it
}
function show(type, title, sub, rows = []) {
  const box = $('scan_result');
  box.dataset.type = type;
  $('result_mark').textContent = MARKS[type];
  $('result_title').textContent = title;
  $('result_sub').textContent = sub;
  $('result_sub').hidden = !sub; // no empty line under a title-only card
  const cmp = $('result_cmp');
  cmp.textContent = '';
  cmp.hidden = rows.length === 0;
  $('result_stock').hidden = true; // finish() shows it again for a sack with not enough stock
  rows.forEach(([label, value, same, tone]) => { // tone 'good': a green value with no mark (the Sacks count)
    el('span', 'result-label', label, cmp);
    el('span', same === false ? 'result-value is-bad' : tone === 'good' ? 'result-value is-good' : 'result-value', value, cmp);
    el('span', same === undefined ? 'result-mark-sm' : same ? 'result-mark-sm is-ok' : 'result-mark-sm is-x', same === undefined ? '' : same ? '✓' : '✗', cmp);
  });
  box.hidden = false;
}
const hideResult = () => { $('scan_result').hidden = true; };

function setStep(name, state) {
  cards[name].dataset.state = state;
  inputs[name].disabled = state !== 'active';
}

const toScan = () => runs.filter((r) => !r.nothing);
// The run to scan now: the first one not scanned yet, else the first one not done (null = every run done).
const current = () => toScan().find((r) => !r.touched) ?? toScan().find((r) => !r.done) ?? null;
const runNumber = (id) => runs.findIndex((r) => r.run === id) + 1;
// The planned part NAMES are shown, never the codes (the user's rule, 2026-11-16).
const plannedNames = () => toScan().map((r) => r.name).join(', ');
// Mold 0 (no mold) shows nothing (the user, 2026-11-24)
const moldText = (v) => (String(v ?? '').replace(/[^0-9A-Z]/gi, '').replace(/^0+/, '') === '' ? '' : `#${v}`);

function showChips() {
  const box = $('scan_chips');
  box.textContent = '';
  if (machine) el('span', 'scan-chip is-ok', `✓ Machine ${machine}`, box);
}

// The machine's runs in plan order, one checklist line each (option C, the user 2026-11-26): a green dot and its sacks
// once a sack is scanned on it, else "Not started". A status-only run (NO PRODUCTION) has nothing to scan.
function showRuns() {
  const box = $('machine_runs');
  box.textContent = '';
  if (!machine) return;
  runs.forEach((r, i) => {
    const line = el('div', 'queue-run', undefined, box);
    line.dataset.state = r.nothing ? 'none' : r.touched ? 'running' : 'next';
    el('span', 'queue-dot', undefined, line);
    el('span', 'queue-num', `Run ${i + 1}`, line);
    el('span', 'queue-name', r.name, line);
    el('span', 'queue-sub mono', r.nothing ? 'No scan' : r.sacks ? `${r.sacks.n} ${r.sacks.n === 1 ? 'sack' : 'sacks'} · ${r.sacks.kg.toFixed(1)} kg` : r.touched ? 'Running' : 'Not started', line);
  });
}

function reset() {
  machine = '';
  runs = [];
  clearTimeout(resinWait);
  setStep('machine', 'active');
  setStep('resin', 'locked');
  Object.values(inputs).forEach((input) => { input.value = ''; });
  inputs.resin.placeholder = 'Scan the material QR';
  nextBtn.hidden = true;
  changeBtn.hidden = true;
  hideResult();
  showChips();
  showRuns();
  inputs.machine.focus();
}

// Every request carries the shift the page shows. When the shift has changed (07:00 or 19:00), the server answers
// shift_changed without checking anything: the page starts again from the machine in the new shift (UI option A,
// the user's choice, 2026-11-17), and the caller gets null and stops.
async function post(url, body) {
  let result;
  try {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': flow.dataset.token },
      body: JSON.stringify({ ...body, shift: flow.dataset.shift, picked: flow.dataset.shift === flow.dataset.now ? '0' : '1' }),
    });
    result = { status: res.status, data: await res.json().catch(() => null) };
  } catch {
    return { status: 0, data: null };
  }
  if (result.data?.error === 'scanner_off') { location.reload(); return null; } // turned off in Settings: reload into the off page
  if (result.data?.error !== 'shift_changed') return result;
  setShift(result.data.shift, result.data.title, result.data.shift);
  reset();
  show('warn', `The shift changed to ${result.data.title.split(' · ')[1]}`, 'Scan the machine again.');
  return null;
}

// The shift picker (the user, 2026-11-19): Day or Night only, no date. The date is the date of the shift running now
// (Day 07:00-19:00, Night 19:00-07:00; 00:00-06:59 still belongs to the night before), so in the Day shift of Nov 19
// "Night" is the Night shift of Nov 19. Scans are saved to the shift shown. now = the shift running now ("2026-11-19 day").
const pickKey = $('pick_key');
const SHIFT_KEY = 'plan_board_scan_shift';
let nowTitle = $('shift_title').textContent;
function setShift(value, title, now) {
  if (now) [flow.dataset.now, nowTitle] = [now, title];
  flow.dataset.shift = value;
  pickKey.value = value.split(' ')[1];
  $('shift_title').textContent = title;
  $('past_shift').hidden = value === flow.dataset.now;
  $('past_shift').textContent = value > flow.dataset.now ? 'Next shift' : 'Past shift'; // day < night on the same date
  // Remember a picked shift, so a reload keeps it (the user, 2026-11-19: a reload must not quietly go back to Day).
  try {
    if (value === flow.dataset.now) localStorage.removeItem(SHIFT_KEY);
    else localStorage.setItem(SHIFT_KEY, value);
  } catch { /* no storage: a reload shows the shift running now */ }
}
function onPick() {
  const [date, key] = flow.dataset.now.split(' ');
  if (pickKey.value === key) {
    setShift(flow.dataset.now, nowTitle);
    reset();
    return;
  }
  setShift(`${date} ${pickKey.value}`, titleOf(date, pickKey.value));
  reset();
}
pickKey.addEventListener('change', onPick);

// "Thursday, November 19 · Night shift", like Shift::of.
function titleOf(date, key) {
  const day = new Date(`${date}T12:00:00`).toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' });
  return `${day} · ${key === 'day' ? 'Day' : 'Night'} shift`;
}

// At 07:00 and 19:00 the page follows the new shift by itself (the user, 2026-11-19): when the shift picked ahead (Night
// at 18:00) is the one running now, only the badge goes; any other shift moves to the new one, like shift_changed.
// shortcut: uses the PC's clock, so a PC with a wrong clock turns late or early; the server still checks every scan.
setInterval(() => {
  const t = new Date();
  const h = t.getHours();
  if (h < 7) t.setDate(t.getDate() - 1); // 00:00-06:59 belongs to the night before
  const date = `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}-${String(t.getDate()).padStart(2, '0')}`;
  const now = `${date} ${h >= 7 && h < 19 ? 'day' : 'night'}`;
  if (now === flow.dataset.now) return;
  const title = titleOf(...now.split(' '));
  if (flow.dataset.shift === now) {
    setShift(now, title, now); // the shift picked ahead has started: no badge any more
    return;
  }
  setShift(now, title, now);
  reset();
  show('warn', `The shift changed to ${title.split(' · ')[1]}`, 'Scan the machine again.');
}, 30000);

// After a reload: the shift picked before, while it is still the other shift of the same date (else it is forgotten).
try {
  const saved = localStorage.getItem(SHIFT_KEY) ?? '';
  const [date] = flow.dataset.now.split(' ');
  if (saved !== flow.dataset.now && /^\d{4}-\d{2}-\d{2} (day|night)$/.test(saved) && saved.startsWith(`${date} `)) setShift(saved, titleOf(...saved.split(' ')));
  else localStorage.removeItem(SHIFT_KEY);
} catch { /* no storage */ }

function failure(status) {
  if (status === 403) show('bad', 'Not allowed', 'Your role cannot use the scanner.');
  else if (status === 400) show('bad', 'Session expired', 'Reload the page and scan again.');
  else show('bad', 'Something went wrong', 'Scan again. If it keeps happening, tell your supervisor.');
}

// No plan: a modal + the horn (option A, the user 2026-12-03); OK (or Esc, or the scanner's Enter) goes back to the machine.
// With Settings → "Scan without a plan" on (the user 2026-12-04) the same alert shows, then OK opens the material step.
const noPlanDlg = $('noplan_dialog');
let noPlanAllowed = null; // the machine code that may be scanned with no plan, while the modal is open
function noPlan(code, allowed = false) {
  reset();
  hideResult();
  noPlanAllowed = allowed ? code : null;
  $('noplan_title').textContent = `No plan for ${code}`;
  $('noplan_text').textContent = allowed ? 'Scanning is allowed by Settings. The sack is saved as No plan, not checked.' : 'Do not scan material. Ask the planner to add the plan.';
  $('noplan_ok').textContent = allowed ? 'OK, scan the material' : 'OK, scan another machine';
  if (!noPlanDlg.open) noPlanDlg.showModal(); // the OK button gets the focus
  horn();
}
$('noplan_ok').addEventListener('click', () => noPlanDlg.close());
noPlanDlg.addEventListener('close', () => {
  if (noPlanAllowed === null) return inputs.machine.focus();
  machine = noPlanAllowed;
  noPlanAllowed = null;
  runs = [];
  setStep('machine', 'done');
  showRuns();
  toMaterial();
});

async function scanMachine(value) {
  const code = value.trim();
  if (code === '') return;
  if (code.includes('|')) {
    show('warn', 'Scan the machine first', 'The material is checked against the machine.');
    return;
  }

  inputs.machine.disabled = true; // one scan at a time
  const res = await post(flow.dataset.machineUrl, { code });
  if (!res) return; // the shift changed
  const { status, data } = res;
  inputs.machine.disabled = false;
  inputs.machine.value = '';

  if (status === 404) {
    show('bad', 'Machine not found', 'Scan the machine QR again.');
    inputs.machine.focus();
    return;
  }
  if (!data || !data.ok) {
    failure(status);
    inputs.machine.focus();
    return;
  }
  if (data.planned.length === 0) { // no plan: the alert; the material step stays locked unless Settings allows it (data.unplanned)
    noPlan(data.machine, data.unplanned === true);
    return;
  }

  machine = data.machine;
  runs = data.planned;
  setStep('machine', 'done');
  hideResult();
  showRuns();
  toMaterial();
  // Every run was done earlier in this shift: a machine takes many sacks a shift, so each new sack is scanned and
  // logged too (the user, 2026-11-20).
  if (!current()) show('info', 'All runs are done', `Loading more material on ${machine}? Scan the sack.`);
}

// The material step, open for the next sack; the server picks the run of each sack.
function toMaterial() {
  setStep('resin', 'active');
  inputs.resin.value = '';
  $('resin_part').textContent = runs.length ? `Planned on ${machine}: ${plannedNames()}` : `No plan on ${machine} · saved, not checked`;
  changeBtn.hidden = false;
  nextBtn.hidden = false;
  showChips();
  inputs.resin.focus();
}

// How many sacks of the material in the machine were loaded, across shifts, from 0 again when another material is loaded
// (the user, 2026-12-02: "kung ilang sack na na sscan"; "same parin ABS ... ulet na ulet").
const sacksRow = (data) => (data.machine_sacks?.n ? [['Sacks', `${data.machine_sacks.n} ${data.machine_sacks.n === 1 ? 'sack' : 'sacks'} · ${data.machine_sacks.kg.toFixed(1)} kg`, undefined, 'good']] : []); // green (the user, 2026-12-02)

function finish(data) {
  const { result, resin, progress } = data;
  inputs.resin.value = '';
  runs = data.planned;
  showRuns();
  toMaterial();

  if (result === 'no_plan' || (result === 'unknown_resin' && runs.length === 0)) { // Scan without a plan (Settings, 2026-12-04)
    const material = ['Material', `${resin.id} · ${resin.name ?? 'not in the material list'}`, undefined];
    if (result === 'no_plan') show('warn', `No plan for ${machine}`, 'Saved, not checked against a plan.', [material, ...sacksRow(data)]);
    else { horn(); show('bad', 'Unknown material', 'Not in the material list. Do not load this sack.', [material]); }
    return;
  }

  // The run the sack matched: its part code and mold from the plan (or the last box), shown with no ✓ (not scanned)
  const rows = [
    ['Part Code', data.part || '—', undefined],
    ['Mold', moldText(data.mold) || '—', undefined],
    ['Material', `${resin.id} · ${resin.name ?? 'not in the material list'}`, result === 'ok'],
  ];
  if (result !== 'ok') { // the material that would be the same as the plan
    rows.push(['Plan', data.needs, undefined]);
    horn();
    show('bad', 'Different from plan', 'Do not load this sack.', rows);
    return;
  }
  // The sack went OUT of the molding_resin stock as BLEND_OUT (2026-12-02); never twice for one sack, a failure tells IT
  const stock = data.stock?.status;
  rows.push(...sacksRow(data));
  if (stock) rows.push(['Stock',stock === 'issued' ? `Issued ${data.stock.kg} kg · left ${data.stock.balance} kg` : stock === 'already' ? 'Already issued · not deducted again' : 'Not recorded · tell IT', stock === 'failed' ? false : undefined]); // a low stock is not a red ✗: the amber note below says it
  const done = progress.done < progress.total ? `Run ${runNumber(data.run)} done · ${progress.done} of ${progress.total}` : ''; // another run is waiting
  show('ok', 'Same as plan', done, rows); // "· You can load it" removed (the user, 2026-12-02)
  // Not enough stock (option A, the user 2026-12-04): loaded and deducted anyway, an amber note under the card
  const low = $('result_stock');
  low.hidden = !data.stock?.low;
  if (data.stock?.low) {
    const form = FORM_NAMES[data.stock.form] ?? data.stock.form;
    low.querySelector('b').textContent = data.stock.before > 0 ? `Not enough ${form} stock in the system` : `No ${form} stock in the system`;
    low.querySelector('span').textContent = `It had ${data.stock.before} kg. Tell the material keeper to count it in.`;
  }
}

async function scanResin(value) {
  const qr = value.trim();
  if (qr === '' || inputs.resin.disabled) return; // a scan still being saved, or the 2 s wait after one (waitResin)
  if (!qr.includes('|')) {
    show('warn', 'That is not a material QR', 'Scan the QR on the material sack, or choose Change machine.');
    inputs.resin.value = '';
    return;
  }

  inputs.resin.disabled = true;
  const res = await post(flow.dataset.resinUrl, { code: machine, qr });
  if (!res) return; // the shift changed
  const { status, data } = res;
  inputs.resin.disabled = false;
  inputs.resin.value = '';

  if (data?.error === 'no_plan') return noPlan(machine);
  if (!data || !data.ok) {
    failure(status);
    inputs.resin.focus();
    return;
  }
  if (data.result === 'invalid') {
    show('bad', 'Not a material label', 'Scan the QR on the material sack.');
    inputs.resin.focus();
    return;
  }
  if (data.result === 'duplicate') { // this sack_no was already loaded: nothing saved (the user, 2026-12-02)
    horn();
    show('bad', 'Sack already scanned', `Loaded on ${data.duplicate.machine} · ${data.duplicate.at}. Scan another sack.`, [['Sack', data.resin.serial, false], ['Material', `${data.resin.id} · ${data.resin.name ?? 'not in the material list'}`, undefined], ...sacksRow(data)]);
    inputs.resin.focus();
    return;
  }
  finish(data);
  waitResin();
}

// After a saved sack the material input waits 2 s, so one sack read twice by the scanner is not saved twice (the user,
// 2026-12-01). What is scanned meanwhile is dropped.
const RESIN_WAIT_MS = 2000;
let resinWait = 0;
function waitResin() {
  if (cards.resin.dataset.state !== 'active') return;
  inputs.resin.disabled = true;
  inputs.resin.placeholder = 'Wait…';
  clearTimeout(resinWait);
  resinWait = setTimeout(() => {
    inputs.resin.placeholder = 'Scan the material QR';
    inputs.resin.value = '';
    if (cards.resin.dataset.state !== 'active') return;
    inputs.resin.disabled = false;
    inputs.resin.focus();
  }, RESIN_WAIT_MS);
}

// A barcode scanner types the code and then presses Enter (Zebra: DataWedge "Send ENTER key").
function onEnter(input, handler) {
  input.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter') return;
    event.preventDefault();
    handler(once(input.value));
  });
}
// The Zebra trigger pressed twice can type the same code twice before one Enter ("1S3B1S3B", the user 2026-12-04):
// a value that is one code repeated is read as that code, once.
function once(value) {
  const v = value.trim();
  const half = v.length / 2;
  return v.length > 1 && v.length % 2 === 0 && v.slice(0, half) === v.slice(half) ? v.slice(0, half) : v;
}
console.assert(once('1S3B1S3B') === '1S3B' && once('230|15|M|2600099230|15|M|2600099') === '230|15|M|2600099' && once('1S3B') === '1S3B' && once('1S3C') === '1S3C', 'once()');

onEnter(inputs.machine, scanMachine);
onEnter(inputs.resin, scanResin);
changeBtn.addEventListener('click', reset);
nextBtn.addEventListener('click', reset);

// The scan fields have inputmode="none": a Zebra phone shows no keyboard when the page focuses them, and the scanner still
// types into them. The keyboard button beside a field turns typing on (or off again) for that field (the user, 2026-12-01).
document.querySelectorAll('.kbd-btn').forEach((btn) => {
  const input = $(btn.dataset.kbdFor);
  btn.addEventListener('mousedown', (e) => e.preventDefault()); // keep the focus in the field
  btn.addEventListener('click', () => {
    const typing = input.inputMode === 'none';
    input.inputMode = typing ? btn.dataset.mode : 'none';
    btn.setAttribute('aria-pressed', String(typing));
    if (input.disabled) return;
    input.blur(); // focus again so the phone opens (or closes) its keyboard with the new mode
    input.focus();
  });
});

// History (the user, 2026-12-02): a bottom sheet with the scans of the machine being scanned now, this shift, newest
// first (every MH; never other machines). No machine yet: it says to scan one first. Reads only.
const historyDlg = $('history_dialog');
const FORM_NAMES = { V: 'Virgin', M: 'Mixed', R: 'Recycled' };
const RESULT_TEXT = { ok: 'Same as plan', wrong: 'Different from plan', unknown_resin: 'Unknown material', invalid: 'Not a material QR', no_plan: 'Saved, not checked' }; // no_plan: older scans only (the "Scan without a plan" switch was removed 2026-12-03)
function historyNote(list, text) {
  list.textContent = '';
  el('li', 'scan-history-empty', text, list);
}
$('history_btn').addEventListener('click', async () => {
  const list = $('history_list');
  $('history_title').textContent = machine ? `History · ${machine}` : 'History';
  $('history_shift').textContent = pickKey.selectedOptions[0]?.text ?? '';
  if (!historyDlg.open) historyDlg.showModal();
  if (!machine) return historyNote(list, 'Scan a machine first to see its scans.');
  historyNote(list, 'Loading…');
  const res = await post(flow.dataset.historyUrl, { code: machine });
  if (!res) return historyDlg.close(); // the shift changed: the page started again
  const scans = res.data?.scans;
  if (!res.data?.ok || !scans) return historyNote(list, 'Could not load the history. Try again.');
  if (!scans.length) return historyNote(list, `No scans on ${machine} yet this shift.`);
  list.textContent = '';
  scans.forEach((s) => {
    const bad = ['wrong', 'unknown_resin'].includes(s.result);
    const row = el('li', `scan-history-row${s.result === 'ok' ? ' is-ok' : bad ? ' is-x' : ''}`, undefined, list);
    el('span', 'scan-history-mark', s.result === 'ok' ? '✓' : bad ? '✗' : 'i', row).setAttribute('aria-hidden', 'true');
    const body = el('div', 'scan-history-body', undefined, row);
    el('strong', undefined, RESULT_TEXT[s.result] ?? s.result, body);
    const what = [s.sack ? `Sack ${s.sack}` : null, s.kg != null ? `${s.kg} kg` : null, bad ? 'Do not load' : FORM_NAMES[s.form] ?? null].filter(Boolean);
    el('span', 'scan-history-sub', what.join(' · ') || (s.material ?? ''), body);
    el('span', 'scan-history-sub', s.by, body);
    el('span', 'scan-history-time', s.time, row);
  });
});
$('history_close').addEventListener('click', () => historyDlg.close());
historyDlg.addEventListener('click', (e) => { // a tap on the dark backdrop, outside the sheet (its own padding does not count)
  const r = historyDlg.getBoundingClientRect();
  if (e.target === historyDlg && (e.clientY < r.top || e.clientY > r.bottom || e.clientX < r.left || e.clientX > r.right)) historyDlg.close();
});
historyDlg.addEventListener('close', () => { // back to the scan field, so the next scan lands in it
  const input = cards.resin.dataset.state === 'active' ? inputs.resin : inputs.machine;
  if (!input.disabled) input.focus();
});

// The ☰ side sheet (no header on the Scanner, option A, 2026-12-04): once closed, the scan field of the step to do gets the
// focus back, so the next trigger press types into it, not into the ☰ button.
$('side_menu')?.addEventListener('close', () => setTimeout(() => {
  const input = cards.resin.dataset.state === 'active' ? inputs.resin : inputs.machine;
  if (!input.disabled) input.focus();
}, 0));
