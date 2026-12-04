// Stock -> Loaded (2026-12-04): the Line dropdown and the search filter the rows in the page together (no request); the shift picker
// loads by itself; on the shift running now (data-live) the cards and the rows are fetched again every minute.
const line = document.querySelector('#load_line');
const search = document.querySelector('#load_search');
const none = document.querySelector('#load_none');

function filter() {
  const rows = [...document.querySelectorAll('#load_rows tr')];
  const words = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
  let shown = 0;
  for (const tr of rows) {
    tr.hidden = (line.value !== '' && tr.dataset.line !== line.value) || !words.every((w) => tr.textContent.toLowerCase().includes(w));
    shown += tr.hidden ? 0 : 1;
  }
  none.textContent = rows.length ? 'No load matches.' : 'No sack was loaded in this shift.';
  none.hidden = rows.length > 0 && shown > 0;
}

// Light refresh (the user 2026-12-04: "1m, hindi mabigat"): one GET of this page, only the cards and rows are swapped, the filters stay; not while the tab is hidden.
async function refresh() {
  if (document.hidden) return;
  try {
    const res = await fetch(location.href, { headers: { 'X-Requested-With': 'fetch' } });
    if (!res.ok || res.redirected) return; // logged out: leave the page as it is
    const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
    for (const sel of ['.stock-kpis', '#load_rows']) {
      const fresh = doc.querySelector(sel);
      if (fresh) document.querySelector(sel)?.replaceWith(fresh);
    }
    filter();
  } catch { /* offline: try again next minute */ }
}

line.addEventListener('change', filter);
search.addEventListener('input', filter);
document.querySelector('.stock-shift')?.addEventListener('change', (e) => e.currentTarget.requestSubmit()); // no Show button (the user 2026-12-04)
if (document.querySelector('.teams-main[data-live]')) setInterval(refresh, 60000); // a past shift does not change
