// Tabs for the lines on the Dashboard and the Plan page: one tab per line, a small badge on the tab, and the line
// the person chose last is remembered in this browser. The tabs show even when there is only one line.

const read = (key) => {
  try { return localStorage.getItem(key) ?? ''; } catch { return ''; } // storage can be blocked: just forget
};

/** The line to show: the current one, else the remembered one, else the first. */
export function pickLine(names, current, key) {
  return [current, read(key)].find((name) => names.includes(name)) ?? names[0];
}

/**
 * @param {HTMLElement} parent
 * @param {{name: string, badge: ?{text: string, tone: 'danger'|'success'|'muted'}, people?: {id: number, name: string, initials: string}[]}[]} lines
 *   people: the planners on that line right now, as small initials circles after the name (the Plan page, 2026-11-23)
 * @param {string} selected name of the line that is open
 * @param {string} key localStorage key that remembers the choice
 * @param {(name: string) => void} onSelect
 * @param {boolean} [full] true: every tab says the whole name, "Line 3" (the public board, the user's request, 2026-11-18)
 */
export function renderLineTabs(parent, lines, selected, key, onSelect, full = false) {
  const bar = document.createElement('div');
  bar.className = 'line-tabs';
  bar.setAttribute('role', 'group');
  bar.setAttribute('aria-label', 'Lines');
  // Names like "Line 3" show as "3" under one small "Line" label; any other name is shown whole.
  const short = !full && lines.every((l) => /^Line\s+\S+$/i.test(l.name));
  if (short) {
    const label = document.createElement('span');
    label.className = 'line-tabs-label';
    label.textContent = 'Line';
    bar.append(label);
  }
  for (const line of lines) {
    const tab = document.createElement('button');
    tab.type = 'button';
    tab.className = 'line-tab';
    tab.setAttribute('aria-pressed', String(line.name === selected));
    tab.setAttribute('aria-label', line.badge ? `${line.name}, ${line.badge.text}` : line.name);
    tab.append(short ? line.name.replace(/^Line\s+/i, '') : line.name);
    if (line.badge) { // a colored dot; the exact numbers are in the chips below
      const dot = document.createElement('span');
      dot.className = 'line-dot';
      dot.dataset.tone = line.badge.tone;
      dot.title = line.badge.text;
      tab.append(dot);
    }
    if (line.people?.length) {
      const group = document.createElement('span');
      group.className = 'tab-people';
      for (const p of line.people.slice(0, 3)) {
        const av = document.createElement('span');
        av.className = 'tab-avatar';
        av.dataset.tone = String(p.id % 6); // one color per person
        av.title = p.name;
        av.textContent = p.initials; // textContent: names come from the database
        group.append(av);
      }
      if (line.people.length > 3) {
        const more = document.createElement('span');
        more.className = 'tab-avatar tab-avatar-more';
        more.textContent = `+${line.people.length - 3}`;
        group.append(more);
      }
      tab.append(group);
      tab.setAttribute('aria-label', `${tab.getAttribute('aria-label')}, on it now: ${line.people.map((p) => p.name).join(', ')}`);
    }
    tab.addEventListener('click', () => {
      try { localStorage.setItem(key, line.name); } catch { /* not remembered, still works */ }
      onSelect(line.name);
    });
    bar.append(tab);
  }
  parent.append(bar);
  // A narrow screen scrolls the strip sideways: bring the open tab to the middle (the strip only, never the page).
  const open = bar.querySelector('[aria-pressed="true"]');
  if (open) bar.scrollLeft = open.offsetLeft - (bar.clientWidth - open.offsetWidth) / 2;
}
