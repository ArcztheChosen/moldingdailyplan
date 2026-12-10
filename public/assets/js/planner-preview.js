// Sheet preview of the Plan (option A, the user 2026-11-25): the Excel drawn as HTML by the server (PlanExcel::html).
// This only fits it to the screen, zooms it (mouse wheel; + / − / 0 keys) and shrinks the "shrink to fit" cells like Excel does.
const view = document.querySelector('#sheet_view');
const box = document.querySelector('#sheet_scale');
const sheet = box?.querySelector('.xl-sheet');
const label = document.querySelector('#zoom_value');
const STEPS = [0.1, 0.15, 0.2, 0.25, 0.33, 0.5, 0.67, 0.8, 1];

// A new date or shift shows that sheet at once (no Show button needed).
document.querySelector('#preview_shift')?.addEventListener('change', (e) => e.currentTarget.submit());

if (sheet) {
  // Excel's "shrink to fit" (codes, targets, mats): a text wider than its cell gets a smaller font until it fits.
  for (const td of sheet.querySelectorAll('.xl-shrink')) {
    if (td.scrollWidth > td.clientWidth) {
      const size = parseFloat(getComputedStyle(td).fontSize);
      td.style.fontSize = `${Math.floor(size * (td.clientWidth - 8) / td.scrollWidth)}px`;
    }
  }

  const width = sheet.offsetWidth;
  const height = sheet.offsetHeight;
  let scale = 1;
  let fitted = true; // follows the window while "Fit" is on

  const fitScale = () => Math.min(1, (view.clientWidth - 2) / width);
  // Columns A (LINE) and B (M/C, NAME, ...) stay at the left on a side scroll, like Excel's Freeze Panes (the user 2026-12-10:
  // zoomed in, the Line could not be seen). Not CSS sticky: the sheet is scaled, so the shift is the scroll divided by the zoom.
  const frozen = [...sheet.querySelectorAll('.xl-freeze')];
  const freeze = () => {
    const dx = view.scrollLeft / scale;
    for (const td of frozen) td.style.transform = dx ? `translateX(${dx}px)` : '';
  };
  view.addEventListener('scroll', freeze, { passive: true });
  const apply = (s) => {
    scale = Math.max(STEPS[0], Math.min(1, s));
    sheet.style.transform = `scale(${scale})`;
    box.style.width = `${Math.round(width * scale)}px`;
    box.style.height = `${Math.round(height * scale)}px`;
    label.textContent = `${Math.round(scale * 100)}%`;
    freeze();
  };
  const step = (dir) => {
    fitted = false;
    const next = dir > 0 ? STEPS.find((s) => s > scale + 0.001) : [...STEPS].reverse().find((s) => s < scale - 0.001);
    apply(next ?? scale);
  };

  // No − Fit + buttons (the user 2026-12-03): the wheel zooms; with the sheet focused, + / − zoom and 0 fits again.
  view.addEventListener('keydown', (e) => {
    if (e.key === '+' || e.key === '=') step(1);
    else if (e.key === '-') step(-1);
    else if (e.key === '0') { fitted = true; apply(fitScale()); }
    else return;
    e.preventDefault();
  });
  window.addEventListener('resize', () => { if (fitted) apply(fitScale()); });
  apply(fitScale());

  // up / down: the sheet box when it scrolls itself, else the panel around it (the page layout scrolls there)
  const yBoxOf = () => (view.scrollHeight > view.clientHeight ? view : view.closest('.preview-panel') ?? view);

  // Mouse wheel = zoom in / out (the user 2026-12-03), one step per notch, keeping the spot under the cursor in place.
  let wheelAt = 0;
  view.addEventListener('wheel', (e) => {
    e.preventDefault();
    if (e.timeStamp - wheelAt < 80) return; // a touchpad sends many small wheel events: one step per gesture tick
    wheelAt = e.timeStamp;
    const before = sheet.getBoundingClientRect();
    const sx = (e.clientX - before.left) / scale;
    const sy = (e.clientY - before.top) / scale;
    step(e.deltaY < 0 ? 1 : -1);
    const after = sheet.getBoundingClientRect();
    view.scrollLeft += after.left + sx * scale - e.clientX;
    yBoxOf().scrollTop += after.top + sy * scale - e.clientY;
  }, { passive: false });

  // Pan (the user 2026-12-03): drag the sheet with the mouse to move around it when zoomed in; touch already swipes.
  let drag = null;
  view.addEventListener('pointerdown', (e) => {
    if (e.pointerType !== 'mouse' || e.button !== 0) return;
    const yBox = yBoxOf();
    drag = { x: e.clientX, y: e.clientY, left: view.scrollLeft, top: yBox.scrollTop, yBox };
    view.setPointerCapture(e.pointerId);
    view.classList.add('is-panning');
  });
  view.addEventListener('pointermove', (e) => {
    if (!drag) return;
    view.scrollLeft = drag.left - (e.clientX - drag.x);
    drag.yBox.scrollTop = drag.top - (e.clientY - drag.y);
  });
  const stop = () => { drag = null; view.classList.remove('is-panning'); };
  view.addEventListener('pointerup', stop);
  view.addEventListener('pointercancel', stop);
}
