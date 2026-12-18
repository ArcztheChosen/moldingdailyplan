// Zoom and pan of an Excel sheet drawn as HTML (PlanExcel::html): the Sheet preview and the Notes preview.
// Wheel, the [data-zoom] buttons and + / − zoom; 0 fits again; drag with the mouse to pan (the user 2026-12-03 / 12-17).
const ALL_STEPS = [0.1, 0.15, 0.2, 0.25, 0.33, 0.5, 0.67, 0.8, 1, 1.25, 1.5, 1.75, 2];

// max: the biggest zoom (1 = 100% for the big Plan sheet; the small Conversion sheet goes to 2, the user 2026-12-18)
export function sheetZoom(view, box, label, max = 1) {
  const STEPS = ALL_STEPS.filter((s) => s <= max);
  let sheet = null;
  let width = 0;
  let height = 0;
  let frozen = [];
  let scale = 1;
  let fitted = true; // follows the panel's width until zoomed by hand

  const fitScale = () => Math.min(max, (view.clientWidth - 2) / width);
  // Columns A (LINE) and B (M/C, NAME, ...) stay at the left on a side scroll, like Excel's Freeze Panes (the user 2026-12-10:
  // zoomed in, the Line could not be seen). Not CSS sticky: the sheet is scaled, so the shift is the scroll divided by the zoom.
  const freeze = () => {
    const dx = view.scrollLeft / scale;
    for (const td of frozen) td.style.transform = dx ? `translateX(${dx}px)` : '';
  };
  const apply = (s) => {
    if (!sheet) return;
    scale = Math.max(STEPS[0], Math.min(max, s));
    sheet.style.transform = `scale(${scale})`;
    box.style.width = `${Math.round(width * scale)}px`;
    box.style.height = `${Math.round(height * scale)}px`;
    if (label) label.textContent = `${Math.round(scale * 100)}%`;
    freeze();
  };
  const step = (dir) => {
    fitted = false;
    const next = dir > 0 ? STEPS.find((s) => s > scale + 0.001) : [...STEPS].reverse().find((s) => s < scale - 0.001);
    apply(next ?? scale);
  };
  const fit = () => apply(fitted ? fitScale() : scale);

  view.addEventListener('scroll', freeze, { passive: true });
  for (const b of document.querySelectorAll('[data-zoom]')) b.addEventListener('click', () => step(Number(b.dataset.zoom)));
  view.addEventListener('keydown', (e) => {
    if (e.key === '+' || e.key === '=') step(1);
    else if (e.key === '-') step(-1);
    else if (e.key === '0') { fitted = true; fit(); }
    else return;
    e.preventDefault();
  });
  window.addEventListener('resize', fit);

  // up / down: the sheet box when it scrolls itself, else the panel around it (or the page)
  const yBoxOf = () => (view.scrollHeight > view.clientHeight ? view : view.closest('.preview-panel') ?? document.scrollingElement);

  // Mouse wheel = zoom in / out, one step per notch, keeping the spot under the cursor in place.
  let wheelAt = 0;
  view.addEventListener('wheel', (e) => {
    if (!sheet) return;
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

  // Pan: drag the sheet with the mouse when zoomed in; touch already swipes.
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

  return {
    fit,
    // a sheet just drawn (or drawn again): measure it, then show it at the zoom in use
    use(next) {
      sheet = next;
      sheet.style.transform = '';
      // Excel's "shrink to fit" (codes, targets, mats): a text wider than its cell gets a smaller font until it fits.
      for (const td of sheet.querySelectorAll('.xl-shrink')) {
        if (td.scrollWidth > td.clientWidth) td.style.fontSize = `${Math.floor(parseFloat(getComputedStyle(td).fontSize) * (td.clientWidth - 8) / td.scrollWidth)}px`;
      }
      width = sheet.offsetWidth;
      height = sheet.offsetHeight;
      frozen = [...sheet.querySelectorAll('.xl-freeze')];
      fit();
    },
  };
}
