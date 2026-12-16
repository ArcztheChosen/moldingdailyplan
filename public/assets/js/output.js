// Output per line: drag the table with the mouse (the hand, the user 2026-12-16). Touch already swipes it.
const box = document.querySelector('.output-card');
let drag = null;

box.addEventListener('pointerdown', (e) => {
  if (e.pointerType !== 'mouse' || e.button !== 0 || e.offsetX >= box.clientWidth || e.offsetY >= box.clientHeight) return; // not on a scrollbar
  drag = { x: e.clientX, y: e.clientY, left: box.scrollLeft, top: box.scrollTop };
  box.setPointerCapture(e.pointerId);
  box.classList.add('is-panning');
  e.preventDefault(); // no text selection while dragging
});

box.addEventListener('pointermove', (e) => {
  if (!drag) return;
  box.scrollLeft = drag.left - (e.clientX - drag.x);
  box.scrollTop = drag.top - (e.clientY - drag.y);
});

for (const type of ['pointerup', 'pointercancel']) {
  box.addEventListener(type, () => {
    drag = null;
    box.classList.remove('is-panning');
  });
}

const first = document.querySelector('.output-table thead th');
if (first) first.closest('table').style.setProperty('--first', `${first.offsetWidth}px`);

// The scroll wheel zooms the table in and out, 50 % to 150 % (the user, 2026-12-16); moving around = dragging
const table = box.querySelector('.output-table');
let zoom = Number(localStorage.getItem('output_zoom')) || 1;
table.style.zoom = zoom;
box.addEventListener('wheel', (e) => {
  e.preventDefault(); // no page scroll, no browser zoom
  const next = Math.min(1.5, Math.max(0.5, Math.round((zoom - Math.sign(e.deltaY) * 0.1) * 10) / 10));
  if (next === zoom) return;
  const rect = box.getBoundingClientRect(); // keep the cell under the mouse in place
  const x = (box.scrollLeft + e.clientX - rect.left) / zoom;
  const y = (box.scrollTop + e.clientY - rect.top) / zoom;
  zoom = next;
  table.style.zoom = zoom;
  box.scrollLeft = x * zoom - (e.clientX - rect.left);
  box.scrollTop = y * zoom - (e.clientY - rect.top);
  localStorage.setItem('output_zoom', String(zoom));
}, { passive: false });

// Full screen: the table alone covers the window; Esc or the button goes back
const close = document.querySelector('.output-close');
const full = (on) => {
  document.body.classList.toggle('output-full', on);
  close.hidden = !on;
};
document.querySelector('.output-full-btn')?.addEventListener('click', () => full(true));
close?.addEventListener('click', () => full(false));
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') full(false); });

// Refresh button, and Live (today only, the user 2026-12-16): the cards and the table are read again every 30 s; zoom, scroll and full screen stay.
async function refresh() {
  const res = await fetch(location.href).catch(() => null);
  if (!res?.ok) return;
  const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
  const fresh = doc.querySelector('.output-table');
  if (!fresh) return; // signed out or an error page: keep what is shown
  const cards = document.querySelector('.output-kpis'), freshCards = doc.querySelector('.output-kpis');
  if (!cards !== !freshCards || !document.querySelector('.output-live') !== !doc.querySelector('.output-live')) { location.reload(); return; } // first rows, or a new day
  cards?.replaceWith(freshCards);
  table.replaceChildren(...fresh.childNodes);
  const head = table.querySelector('thead th');
  if (head) table.style.setProperty('--first', `${head.offsetWidth}px`);
}
if (document.querySelector('.output-live')) setInterval(() => { if (!document.hidden && !drag) refresh(); }, 30000);
document.querySelector('.output-refresh').addEventListener('click', async (e) => {
  const button = e.currentTarget;
  button.disabled = true;
  const spinner = document.querySelector('.page-loading');
  spinner.hidden = false;
  await Promise.all([refresh(), new Promise((done) => setTimeout(done, 1500))]); // at least 1.5 s on screen (the user, 2026-12-16)
  spinner.hidden = true;
  button.disabled = false;
});
