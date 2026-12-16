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
document.querySelector('.output-expand')?.addEventListener('click', () => full(true));
close?.addEventListener('click', () => full(false));
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') full(false); });
