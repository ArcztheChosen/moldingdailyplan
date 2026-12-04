// Production stock (2026-12-04): the search filters the material rows in the page (no request); the shift picker loads by itself;
// every minute the cards, the pools and the Movements panel are fetched again (the pools are the stock NOW, so on any shift).
const search = document.querySelector('#stock_search');
const none = document.querySelector('#stock_none');

function filter() {
  const rows = [...document.querySelectorAll('#stock_rows tr')];
  const words = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
  let shown = 0;
  for (const tr of rows) {
    tr.hidden = !words.every((w) => tr.textContent.toLowerCase().includes(w));
    shown += tr.hidden ? 0 : 1;
  }
  none.textContent = rows.length ? 'No material matches the search.' : 'No material in the molding area.';
  none.hidden = rows.length > 0 && shown > 0;
}

// Light refresh (the user 2026-12-04: "1m, hindi mabigat"): one GET of this page, only these parts are swapped, the search stays; not while the tab is hidden.
async function refresh() {
  if (document.hidden || document.activeElement?.closest('.stock-shift')) return; // not while the picker is being used
  try {
    const res = await fetch(location.href, { headers: { 'X-Requested-With': 'fetch' } });
    if (!res.ok || res.redirected) return; // logged out: leave the page as it is
    const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
    for (const sel of ['.stock-kpis', '#stock_count', '#stock_rows', '.stock-moves']) {
      const fresh = doc.querySelector(sel);
      if (fresh) document.querySelector(sel)?.replaceWith(fresh);
    }
    filter();
  } catch { /* offline: try again next minute */ }
}

search?.addEventListener('input', filter);
// The date / Day-Night picker loads the shift by itself, no Show button (the user 2026-12-04: "hindi ba automatic to?"); delegated: the panel is swapped by refresh().
document.addEventListener('change', (e) => e.target.closest('.stock-shift')?.requestSubmit());
setInterval(refresh, 60000);
