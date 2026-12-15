// The blue line of the side rail slides from the page you left to the page you opened (ease in-out, the user 2026-12-15).
// Every rail link is a full page load, so the old position is kept in sessionStorage and the line starts there.
const rail = document.querySelector('.teams-rail');
const cur = rail?.querySelector(':scope > a[aria-current]');
if (cur) {
  const top = cur.offsetTop;
  let from = top;
  try { from = Number(sessionStorage.getItem('rail_top')) || top; sessionStorage.setItem('rail_top', String(top)); } catch { /* no storage: no slide */ }
  const line = document.createElement('i');
  line.className = 'rail-line';
  line.style.top = `${from}px`;
  line.style.height = `${cur.offsetHeight}px`;
  rail.append(line);
  line.getBoundingClientRect(); // flush the start position, then move at once (no frame of waiting)
line.style.top = `${top}px`;
}
