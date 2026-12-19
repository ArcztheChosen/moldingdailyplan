// The Plan page's Preview drawer (option A, the user 2026-12-19): the Excel sheet beside the plan, view only. It fetches
// /planner/sheet (PlanExcel::html, every text escaped on the server) when it opens and every 10 seconds while open, and
// keeps its zoom between fetches. It stays open after a change of date or shift (sessionStorage), and never writes anything.
import { sheetZoom } from './modules/sheet-zoom.js?v=2'; // bump ?v= when the module changes
const drawer = document.querySelector('#plan_drawer');
const box = document.querySelector('#drawer_scale');
const buttons = document.querySelectorAll('[data-drawer-open]');
const KEY = 'plan_board_preview_open'; // the plan_board_ prefix like the other keys here
const zoom = sheetZoom(box.parentElement, box, document.querySelector('#drawer_zoom'));
const dateInput = document.querySelector('#drawer_date');
const zoomIn = drawer.querySelector('[data-zoom="1"]');
let opened = false;
let html = '';
let timer = 0;

async function load() {
  try {
    const q = new URLSearchParams({ date: dateInput.value, shift: drawer.querySelector('[name=drawer_shift]:checked').value });
    const res = await fetch(`${drawer.dataset.sheetUrl}?${q}`, { headers: { Accept: 'text/html' }, cache: 'no-store' });
    if (!res.ok) throw new Error('bad answer');
    const next = await res.text();
    if (next === html) return;
    box.innerHTML = html = next;
    const sheet = box.querySelector('.xl-sheet');
    if (sheet) {
      zoom.use(sheet);
      if (!opened) { opened = true; for (let i = 0; i < 3; i++) zoomIn.click(); } // fit is about 13%, too small to read: start 3 steps up (25%), then it keeps the zoom
    }
  } catch {
    if (!html) box.textContent = 'Could not load the preview.';
  }
}

function set(open) {
  drawer.classList.toggle('is-open', open);
  drawer.inert = !open;
  for (const b of buttons) b.setAttribute('aria-expanded', String(open));
  sessionStorage.setItem(KEY, open ? '1' : '');
  clearInterval(timer);
  if (open) {
    load();
    zoom.fit();
    timer = setInterval(() => { if (!document.hidden) load(); }, 10000);
  }
}

for (const el of [dateInput, ...drawer.querySelectorAll('[name=drawer_shift]')]) el.addEventListener('change', () => { if (dateInput.value) load(); }); // its own date and shift, the Plan's stay as they are
for (const b of buttons) b.addEventListener('click', () => set(!drawer.classList.contains('is-open')));
drawer.querySelector('[data-drawer-close]').addEventListener('click', () => set(false));
document.addEventListener('keydown', (e) => { // Esc closes it, unless "Add a run" is open (its own Esc comes first)
  if (e.key === 'Escape' && drawer.classList.contains('is-open') && !document.querySelector('#machine.add-open, dialog[open]')) set(false);
});
new ResizeObserver(() => zoom.fit()).observe(box.parentElement); // "Add a run" opening narrows it
if (sessionStorage.getItem(KEY)) set(true);
// A click anywhere outside it closes it (the user 2026-12-19); the click still reaches what was clicked. Its own button toggles.
document.addEventListener('pointerdown', (e) => {
  if (drawer.classList.contains('is-open') && !e.target.closest('#plan_drawer, [data-drawer-open], .teams-right')) set(false);
});
