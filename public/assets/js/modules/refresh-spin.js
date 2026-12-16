// Refresh links marked data-spin: the iPhone-style spinner for 1.5 s, then the page is loaded again (the user, 2026-12-16).
const spokes = Array.from({ length: 8 }, (_, i) => `<line x1="12" y1="2.5" x2="12" y2="7" transform="rotate(${i * 45} 12 12)" opacity="${(i + 1) / 8}"/>`).join('');
const box = Object.assign(document.createElement('div'), { className: 'page-loading', hidden: true });
box.setAttribute('role', 'status');
box.setAttribute('aria-label', 'Loading');
box.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">${spokes}</svg>`;
document.body.append(box);

document.addEventListener('click', (e) => {
  const link = e.target.closest('a[data-spin]');
  if (!link || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) return; // a new tab opens as usual
  e.preventDefault();
  box.hidden = false;
  setTimeout(() => location.assign(link.href), 2000);
});
addEventListener('pageshow', () => { box.hidden = true; }); // back from the browser's cache
