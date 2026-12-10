// 10 rows a page (or perPage) for a table filtered in the page, with the "1–10 of N ‹ 1 ›" of the Settings tables.
// draw() after the rows changed (keeps the page); reset() after a filter changed (back to page 1).
export function tablePager(nav, rowsSelector, match, perPage = 10) {
  const PER_PAGE = perPage;
  let pageNo = 1;
  const arrow = (on, step, mark, label) => (on ? `<a href="#" data-step="${step}" aria-label="${label}">${mark}</a>` : `<span aria-hidden="true">${mark}</span>`);

  function draw() {
    const rows = [...document.querySelectorAll(rowsSelector)];
    const hits = rows.filter(match);
    const pages = Math.max(1, Math.ceil(hits.length / PER_PAGE));
    pageNo = Math.min(pageNo, pages);
    const first = (pageNo - 1) * PER_PAGE;
    const onPage = new Set(hits.slice(first, first + PER_PAGE));
    for (const tr of rows) tr.hidden = !onPage.has(tr);
    const shown = hits.length ? `${first + 1}–${first + onPage.size} of ${hits.length}` : '0 rows';
    nav.innerHTML = `<span>${shown}</span>${arrow(pageNo > 1, -1, '‹', 'Previous page')}<span aria-current="page">${pageNo}</span>${arrow(pageNo < pages, 1, '›', 'Next page')}`;
    return { total: rows.length, matches: hits.length };
  }

  nav.addEventListener('click', (e) => {
    const a = e.target.closest('a[data-step]');
    if (!a) return;
    e.preventDefault();
    pageNo += Number(a.dataset.step);
    draw();
    nav.querySelector(`a[data-step="${a.dataset.step}"]`)?.focus(); // the arrows are redrawn: keep the keyboard on them
  });

  return { draw, reset: () => { pageNo = 1; return draw(); } };
}
