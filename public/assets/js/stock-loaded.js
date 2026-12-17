// Stock -> Loaded (2026-12-04): the Line and Machine dropdowns and the search filter the rows in the page together (no request); the shift picker
// loads by itself; on the shift running now (data-live) the cards and the rows are fetched again every minute.
const line = document.querySelector('#load_line');
const machine = document.querySelector('#load_machine');
const search = document.querySelector('#load_search');
const none = document.querySelector('#load_none');

const matches = (tr) => (line.value === '' || tr.dataset.line === line.value)
  && (machine.value === '' || tr.dataset.machine === machine.value)
  && search.value.trim().toLowerCase().split(/\s+/).every((w) => tr.textContent.toLowerCase().includes(w));
const count = document.querySelector('#load_count');

function filter(toTop = false) {
  const items = [...document.querySelectorAll('#load_rows .hist-item')];
  let shown = 0;
  for (const item of items) if (!(item.hidden = !matches(item))) shown++;
  for (const group of document.querySelectorAll('.load-group')) group.hidden = !group.querySelector('.hist-item:not([hidden])');
  count.textContent = shown === items.length ? `${shown} loads` : `${shown} of ${items.length} loads`;
  none.textContent = items.length ? 'No load matches.' : 'No sack was loaded in this shift.';
  none.hidden = shown > 0;
  if (toTop) document.querySelector('#load_rows').scrollTop = 0;
}

// Light refresh (the user 2026-12-04: "1m, hindi mabigat"): one GET of this page, only the cards and rows are swapped, the filters stay; not while the tab is hidden.
async function refresh() {
  if (document.hidden) return;
  try {
    const res = await fetch(location.href, { headers: { 'X-Requested-With': 'fetch' } });
    if (!res.ok || res.redirected) return; // logged out: leave the page as it is
    const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
    const top = document.querySelector('#load_rows').scrollTop;
    for (const sel of ['.stock-kpis', '#load_rows']) {
      const fresh = doc.querySelector(sel);
      if (fresh) document.querySelector(sel)?.replaceWith(fresh);
    }
    document.querySelector('#load_rows').scrollTop = top;
    filter();
  } catch { /* offline: try again next minute */ }
}

// the line headers of the page's list are not shown: a picked line's machines are listed plain (the user 2026-12-14)
const groups = new Map([...machine.querySelectorAll('optgroup')].map((g) => [g.label, [...g.children]]));
const allMachines = machine.options[0];

function lineChanged() {
  // Line first, then Machine: the dropdown shows only with a line, holding its machines; a machine of another line is unpicked
  machine.hidden = line.value === '';
  const picked = machine.value;
  const options = groups.get(line.value) ?? [];
  machine.replaceChildren(allMachines, ...options);
  machine.value = options.some((o) => o.value === picked) ? picked : '';
  filter(true);
}
line.addEventListener('change', lineChanged);
machine.addEventListener('change', () => filter(true));
search.addEventListener('input', () => filter(true));
lineChanged(); // the browser may bring back a picked line (back / reload)
document.querySelector('.stock-shift')?.addEventListener('change', (e) => e.currentTarget.requestSubmit()); // no Show button (the user 2026-12-04)
if (document.querySelector('.teams-main[data-live]')) setInterval(refresh, 60000); // a past shift does not change
