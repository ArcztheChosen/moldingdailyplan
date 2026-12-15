// A plan that waits for this person's verify (or receive) shows an iPhone-style pop-up, then a toast (the user, 2026-12-09;
// was an amber banner on every page). Each notice shows once per browser session (sessionStorage); a changed plan or a new
// send has a new key, so it pops up again. Asks GET /signoff/waiting now and every minute while the page is in front.
const url = document.querySelector('script[src*="signoff-notice"]')?.dataset.url;
const seen = new Set(JSON.parse(sessionStorage.getItem('signoff_seen') || '[]'));
let busy = false;

function el(tag, cls, text, parent) {
  const n = document.createElement(tag);
  if (cls) n.className = cls;
  if (text) n.textContent = text;
  parent?.append(n);
  return n;
}
const open = (n) => requestAnimationFrame(() => requestAnimationFrame(() => n.classList.add('is-open')));

function toast(item) {
  const t = el('div', 'toast is-warning signoff-toast', '', document.body);
  t.setAttribute('role', 'status');
  el('span', '', item.kind === 'approve' ? `${item.text} · waiting for approval` : `${item.title} · ${item.kind === 'verify' ? 'waiting for your verify' : 'waiting for your receive'}`, t);
  const go = el('a', 'btn btn-sm btn-outline', 'Open', t);
  go.href = item.url;
  const x = el('button', 'btn btn-sm btn-ghost', 'Dismiss', t);
  x.type = 'button';
  x.addEventListener('click', () => { t.classList.remove('is-open'); setTimeout(() => t.remove(), 260); });
  open(t);
}

function modal(item) {
  return new Promise((done) => {
    const d = el('dialog', 'ios-alert', '', document.body);
    const body = el('div', 'ios-alert-body', '', d);
    el('h2', '', item.kind === 'approve' ? 'Waiting for approval' : item.kind === 'verify' ? 'Plan waiting for verify' : 'Plan waiting for receive', body);
    el('p', '', item.kind === 'approve' ? item.text : `${item.title} · ${item.kind === 'verify' ? 'sent' : 'verified'} by ${item.by}`, body);
    const acts = el('div', 'ios-alert-actions', '', d);
    const later = el('button', '', 'Later', acts);
    const go = el('button', '', item.kind === 'approve' ? 'Review' : 'Open', acts);
    later.type = go.type = 'button';
    const close = (then) => { d.classList.remove('is-open'); setTimeout(() => { d.close(); d.remove(); then(); done(); }, 230); };
    later.addEventListener('click', () => close(() => toast(item)));
    go.addEventListener('click', () => { location.href = item.url; });
    d.addEventListener('cancel', (e) => { e.preventDefault(); close(() => toast(item)); });
    d.showModal();
    open(d);
    go.focus();
  });
}

async function check() {
  if (!url || busy || document.hidden || document.querySelector('dialog[open]')) return;
  busy = true;
  try {
    const body = await (await fetch(url, { headers: { Accept: 'application/json' } })).json();
    if (!(body.items ?? []).some((i) => i.kind === 'approve')) sessionStorage.setItem('approve_seen', '0'); // nothing waits any more: the next one pops up
    for (const item of body.items ?? []) {
      if (item.kind === 'approve') { // pops up only when the number goes up in this browser session; a lower number just lowers the mark
        const mark = Number(sessionStorage.getItem('approve_seen') || 0);
        sessionStorage.setItem('approve_seen', String(item.count));
        if (item.count <= mark) continue;
        await modal(item);
        continue;
      }
      if (seen.has(item.key)) continue;
      seen.add(item.key);
      sessionStorage.setItem('signoff_seen', JSON.stringify([...seen]));
      await modal(item);
    }
  } catch { /* offline for a moment: the next check tries again */ }
  busy = false;
}
check();
setInterval(check, 60000);
document.addEventListener('visibilitychange', check);
