// The two dropdowns above an alert list, All by default (the user, 2026-12-09): the kind of alert and the line. The same code
// serves the Dashboard bell, the Alert history and the Plan page bell, so they look and work alike.
export const ALERT_KINDS = [['noscan', 'No material'], ['part', 'Different Part Code'], ['material', 'Different material'], ['over', 'Over produced'], ['kg', 'Over Kg'], ['stock', 'Not enough stock']];
export const kindsOf = (a) => (['noscan', 'over', 'kg', 'stock'].includes(a.kind) ? [a.kind] : [a.part_bad ? 'part' : null, a.material_bad ? 'material' : null].filter(Boolean));
const el = (tag, parent) => parent.appendChild(document.createElement(tag));
export function filterAlerts(host, items, kindsFn, state, redraw) {
  const kinds = ALERT_KINDS.map(([key, label]) => [key, label, items.filter((a) => kindsFn(a).includes(key)).length]).filter(([, , n]) => n);
  const lines = [...new Set(items.map((a) => a.line))].sort((x, y) => String(x).localeCompare(String(y), undefined, { numeric: true }))
    .map((name) => [name, name, items.filter((a) => a.line === name).length]);
  if (state.kind !== 'all' && !kinds.some(([key]) => key === state.kind)) state.kind = 'all';
  if (state.line !== 'all' && !lines.some(([key]) => key === state.line)) state.line = 'all';
  host.hidden = !items.length;
  [['kind', 'All kinds', kinds, 'Kind of alert'], ['line', 'All lines', lines, 'Line']].forEach(([name, all, rows, label], i) => {
    const options = [['all', all, items.length], ...rows].map(([key, text, n]) => [key, `${text} (${n})`]);
    const sign = JSON.stringify(options);
    let pick = host.children[i];
    if (!pick) {
      pick = el('select', host);
      pick.className = 'input';
      pick.setAttribute('aria-label', label);
      pick.addEventListener('change', () => { state[name] = pick.value; redraw(); });
    }
    if (pick.dataset.sign !== sign) {
      pick.dataset.sign = sign;
      pick.textContent = '';
      options.forEach(([key, text]) => { Object.assign(el('option', pick), { textContent: text, value: key }); });
    }
    pick.value = state[name];
  });
  return items.filter((a) => (state.kind === 'all' || kindsFn(a).includes(state.kind)) && (state.line === 'all' || a.line === state.line));
}
