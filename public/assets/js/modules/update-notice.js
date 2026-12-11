// "New update" (option B, the user 2026-12-11): every page asks /version each minute; when the app's files change, a modal
// shows. The Machine board (/board, data-board) counts down 10 s and reloads by itself (a TV, nobody to press a button);
// every other page asks: Reload, or Later (asked again after 5 minutes, until the page is reloaded).
// A classic script (not a module) so document.currentScript gives its data-version-url.
(() => {
const me = document.currentScript;
const url = me.dataset.versionUrl;
const board = 'board' in me.dataset;
const EVERY = 60000;
const LATER = 5 * 60000;
let first = null;
let shown = false;

// typing on the page that a reload would lose (a field changed and not saved)
const unsaved = () => [...document.querySelectorAll('input, textarea, select')].some((el) => {
  if (el.type === 'hidden' || el.disabled || el.closest('[data-autosubmit]')) return false;
  if (el.type === 'checkbox' || el.type === 'radio') return el.checked !== el.defaultChecked;
  if (el.tagName === 'SELECT') return [...el.options].some((o) => o.selected !== o.defaultSelected);
  return el.value !== el.defaultValue;
});

function show() {
  if (shown) return;
  shown = true;
  const box = document.createElement('div');
  box.className = 'update-modal';
  box.setAttribute('role', 'alertdialog');
  box.setAttribute('aria-modal', 'true');
  box.setAttribute('aria-labelledby', 'update_title');
  box.innerHTML = '<div class="update-card"><p class="update-title" id="update_title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>New update</p>'
    + (board
      ? '<p class="update-text">The page reloads in <b data-left>10</b> s</p><div class="update-bar"><span></span></div><button class="btn" type="button" data-now>Reload now</button>'
      : '<p class="update-text">' + (unsaved() ? 'You have typed something not saved yet: save it first, then reload.' : 'Reload to get the newest version.') + '</p>'
        + '<div class="update-actions"><button class="btn btn-outline" type="button" data-later>Later</button><button class="btn" type="button" data-now>Reload</button></div>')
    + '</div>';
  document.body.append(box);
  box.querySelector('[data-now]').addEventListener('click', () => location.reload());
  box.querySelector('[data-now]').focus();
  if (board) {
    let left = 10;
    setInterval(() => {
      left -= 1;
      box.querySelector('[data-left]').textContent = String(Math.max(left, 0));
      if (left <= 0) location.reload();
    }, 1000);
    return;
  }
  const later = () => { box.remove(); shown = false; setTimeout(show, LATER); };
  box.querySelector('[data-later]').addEventListener('click', later);
  box.addEventListener('keydown', (e) => { if (e.key === 'Escape') later(); });
}

async function check() {
  if (shown) return;
  try {
    const res = await fetch(url, { cache: 'no-store' });
    if (!res.ok) return;
    const { v } = await res.json();
    if (first === null) first = v;
    else if (v !== first) show();
  } catch { /* offline: try again next minute */ }
}
// every open page also runs the automatic emails (GET /mail/tick, the user 2026-12-11); the server sends at most once a minute
const mail = () => fetch(url.replace(/version$/, 'mail/tick'), { cache: 'no-store' }).catch(() => {});
check();
mail();
setInterval(() => { check(); mail(); }, EVERY);
})();
