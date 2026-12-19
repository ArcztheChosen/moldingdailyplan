// The planners' cause pop-up (the user, 2026-12-16, design B): every machine that is different from the plan and has no
// cause yet, one at a time on a sheet ("1 of 3"). Later = a small card at the bottom right, kept on every page; the sheet
// comes back by itself when 10 minutes are left. Asks GET /mismatch/waiting now and every minute while in front.
const tag = document.querySelector('script[src*="mismatch-notice"]');
const { url, post, token, issues } = tag.dataset;
const onIssues = location.pathname === new URL(issues, location.href).pathname;
const later = new Set(JSON.parse(sessionStorage.getItem('mm_later') || '[]')); // "id" put off; "id!" = already popped again
let items = [];
let causes = [];
let sheet = null;
let card = null;
let shownId = 0;
let busy = false;

function el(name, cls, text, parent) {
  const n = document.createElement(name);
  if (cls) n.className = cls;
  if (text) n.textContent = text;
  parent?.append(n);
  return n;
}
const save = () => sessionStorage.setItem('mm_later', JSON.stringify([...later]));
const timeLeft = (i) => (i.left > 0 ? `${i.left} min left` : 'time is up');

function drawCard() {
  if (!items.length || sheet) { card?.remove(); card = null; return; }
  if (!card) {
    card = el('button', 'mm-card', '', document.body);
    card.type = 'button';
    // the card takes the planner to Issues, where the row has Add cause (the user, 2026-12-16)
    card.addEventListener('click', () => (onIssues ? openSheet() : location.assign(`${issues}?status=open`)));
  }
  card.replaceChildren();
  el('span', 'mm-icon', '!', card);
  const t = el('span', '', '', card);
  el('b', '', items.length > 1 ? `${items.length} machines different from plan` : `${items[0].machine} different from plan`, t);
  el('span', '', `Add the cause · ${timeLeft(items[0])}`, t);
}

function closeSheet() {
  sheet?.close();
  sheet?.remove();
  sheet = null;
  shownId = 0;
}

function putOff() {
  for (const i of items) later.add(String(i.id));
  for (const i of items) if (i.left <= 10) later.add(`${i.id}!`);
  save();
  closeSheet();
  drawCard();
}

function openSheet() {
  if (!items.length) return;
  if (!sheet) {
    sheet = el('dialog', 'mm-sheet', '', document.body);
    sheet.addEventListener('cancel', (e) => { e.preventDefault(); putOff(); });
    sheet.showModal();
  }
  card?.remove();
  card = null;
  const item = items[0];
  shownId = item.id;
  sheet.replaceChildren();
  const head = el('div', 'mm-head', '', sheet);
  el('span', 'mm-icon', '!', head);
  const h = el('div', '', '', head);
  el('h2', '', `${item.machine} · ${item.line}`, h);
  el('p', '', [item.mh && `MH ${item.mh}`, item.time].filter(Boolean).join(', '), h);
  const side = el('div', 'mm-side', '', head);
  const count = el('p', 'mm-count', '', side);
  el('p', '', timeLeft(item), side);
  count.textContent = `1 of ${items.length}`;

  const rows = el('dl', 'mm-rows', '', sheet);
  for (const [k, v, bad] of [['Part', item.part || '—'], ['Why', item.why], ['Plan', item.plan], ['Loaded', item.loaded, true]]) {
    const r = el('div', '', '', rows);
    el('dt', '', k, r);
    el('dd', bad ? 'is-bad' : '', v, r);
  }

  el('p', 'mm-ask', 'What caused this?', sheet);
  const chips = el('div', 'mm-chips', '', sheet);
  chips.setAttribute('role', 'group');
  chips.setAttribute('aria-label', 'Cause');
  let cause = '';
  for (const name of causes) {
    const b = el('button', 'mm-chip', name, chips);
    b.type = 'button';
    b.setAttribute('aria-pressed', 'false');
    b.addEventListener('click', () => {
      cause = name;
      for (const c of chips.children) c.setAttribute('aria-pressed', String(c === b));
      note.placeholder = name === 'Other' ? 'Type the reason' : 'Add a note (optional)';
      error.textContent = '';
      if (name === 'Other') note.focus();
    });
  }
  const note = el('input', 'input mm-note', '', sheet);
  note.maxLength = 200;
  note.placeholder = 'Add a note (optional)';
  note.setAttribute('aria-label', 'Note');
  let all = null;
  if (items.length > 1) {
    const l = el('label', 'mm-all', '', sheet);
    all = el('input', '', '', l);
    all.type = 'checkbox';
    el('span', 'mm-all-text', `Use this cause for all ${items.length}`, l);
  }
  const error = el('p', 'mm-error', '', sheet);
  error.setAttribute('role', 'alert');
  const ok = el('button', 'mm-verify', 'Verify', sheet);
  ok.type = 'button';
  ok.addEventListener('click', async () => {
    if (!cause || (cause === 'Other' && !note.value.trim())) {
      error.textContent = cause ? 'Type the reason.' : 'Pick a cause.';
      return;
    }
    ok.disabled = true;
    const ids = all?.checked ? items.map((i) => i.id) : [item.id];
    try {
      const res = await fetch(post, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token }, body: JSON.stringify({ ids, cause, note: note.value }) });
      const body = await res.json();
      if (!body.ok) throw new Error(body.error);
      if (body.saved === 0) { // another planner was first: the cause stays theirs
        error.textContent = 'Someone already added a cause for this. Reloading…';
        setTimeout(() => location.reload(), 1500);
        return;
      }
      items = items.filter((i) => !ids.includes(i.id));
      if (onIssues) { location.reload(); return; } // the row and the counts show the cause
      if (items.length) openSheet(); else closeSheet();
    } catch {
      error.textContent = 'Not saved. Reload the page and try again.';
      ok.disabled = false;
    }
  });
  const put = el('button', 'mm-later', 'Later', sheet);
  put.type = 'button';
  put.addEventListener('click', putOff);
}

// the number on Issues in the sidebar, kept current with each check
function railCount(n) {
  const link = document.querySelector('.teams-rail a[href$="/dashboard/record"]');
  if (!link) return;
  let count = link.querySelector('.tab-count');
  if (!n) { count?.remove(); return; }
  count ??= el('span', 'tab-count', '', link);
  count.textContent = n;
  count.setAttribute('aria-label', `${n} waiting`);
}

async function check() {
  if (busy || document.hidden) return;
  busy = true;
  try {
    const body = await (await fetch(url, { headers: { Accept: 'application/json' } })).json();
    if (body.ok) {
      causes = body.causes;
      items = body.items;
      railCount(items.length);
      if (sheet) { // open: keep what is being typed, only the count moves; redraw when this one is gone
        if (!items.some((i) => i.id === shownId)) { if (items.length) openSheet(); else closeSheet(); }
        else {
          items.sort((a, b) => (b.id === shownId) - (a.id === shownId));
          sheet.querySelector('.mm-count').textContent = `1 of ${items.length}`;
        }
      } else {
        const due = items.find((i) => !later.has(String(i.id)) || (i.left <= 10 && !later.has(`${i.id}!`)));
        if (due && !document.querySelector('dialog[open]')) {
          items.sort((a, b) => (b === due) - (a === due));
          openSheet();
        } else drawCard();
      }
    }
  } catch { /* offline for a moment: the next check tries again */ }
  busy = false;
}
// Issues page: "Add cause" on a row opens the sheet for that one
document.addEventListener('click', async (e) => {
  const button = e.target.closest('[data-cause]');
  if (!button) return;
  if (!items.length) await check();
  const id = Number(button.dataset.cause);
  if (sheet || !items.some((i) => i.id === id)) { if (!sheet) location.reload(); return; } // gone meanwhile
  items.sort((a, b) => (b.id === id) - (a.id === id));
  openSheet();
});
check();
setInterval(check, 60000);
document.addEventListener('visibilitychange', check);
