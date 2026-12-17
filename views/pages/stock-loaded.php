<?php
// Stock -> Loaded (option C3, the user 2026-12-04): every sack the TC22 loaded into a machine in a shift, Line and Machine dropdowns + search, totals on top.
// The loads are a scrolling list grouped by line (Apple + Teams, design A, the user 2026-12-17).
// Requires: $loads, $lines, $machineGroups (line => codes), $shift, $error (StockController::loaded).
$machines = count(array_unique(array_map('strtoupper', array_column($loads, 'machine'))));
$twice = count(array_unique(array_column(array_filter($loads, fn (array $l) => $l['twice'] !== null), 'sack')));
$now = Shift::current();
?>
<div class="teams-page">
<?php $railActive = 'loaded'; require __DIR__ . '/../partials/stock-rail.php'; ?>
<div class="teams-main stock-apple hist-apple"<?= $shift == $now ? ' data-live' : '' ?>><?php // data-live: the shift running now, refreshed every minute by stock-loaded.js ?>
  <div class="page-header">
    <div>
      <h1 class="page-title">Loaded into machines</h1>
      <p class="text-sm text-muted"><?= e($shift['title']) ?> · every sack the TC22 scanner loaded</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-ghost btn-sm" data-spin href="<?= e(url('stock/loaded') . (isset($_GET['date']) ? '?' . http_build_query(['date' => $shift['date'], 'key' => $shift['key']]) : '')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.6-6.4L21 8"/><path d="M21 3v5h-5"/></svg>Refresh</a><?php // same as Production stock (the user 2026-12-04: "Stock and Loaded is same") ?>
      <?php $xlsx = ['title' => 'Download Loaded', 'note' => 'Every sack loaded of each date, all lines.', 'action' => url('stock/loaded/excel'), 'choices' => ['name' => 'shift', 'items' => [['both', 'Day and Night', '', true], ['day', 'Day shift', '07:00 to 19:00', true], ['night', 'Night shift', '19:00 to 07:00', true]]], 'from' => $shift['date'], 'to' => $shift['date'], 'label' => 'Excel']; require __DIR__ . '/../partials/xlsx-dialog.php'; ?>
    </div>
  </div>

<?php [$alertType, $alertMessage] = $error ? ['error', $error] : ['', '']; require __DIR__ . '/../components/alert.php'; ?>

  <div class="stock-kpis is-four"><?php // cards like Production stock (option A, the user 2026-12-04) ?>
<?php foreach ([
    ['Loads', (string) count($loads), 'sacks scanned', '<path d="M12 3v10M8 9l4 4 4-4"/><path d="M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/>', false],
    ['Machines', (string) $machines, 'with a load', '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>', false],
    ['Loaded', number_format(array_sum(array_column($loads, 'kg')), 2) . ' kg', 'this shift', '<path d="M6 8h12l2 12H4z"/><path d="M9 8a3 3 0 0 1 6 0"/>', false],
    ['Sack used twice', (string) $twice, $twice ? 'check the amber rows' : 'none', '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/>', $twice > 0],
] as [$label, $value, $sub, $icon, $warn]): ?>
    <div class="stock-kpi<?= $warn ? ' is-warn' : '' ?>"<?= $label === 'Sack used twice' ? ' title="A sack with more than one load in this shift"' : '' ?>>
      <span class="stock-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg></span>
      <div><p class="text-sm text-muted"><?= $label ?></p><p class="stock-kpi-kg"><?= e($value) ?></p><p class="text-xs text-muted"><?= $sub ?></p></div>
    </div>
<?php endforeach; ?>
  </div>

  <div class="card history table-card"><?php // the Settings table look (the user, 2026-12-08): filters and pager on top, 10 rows a page ?>
  <div class="table-bar">
  <form class="stock-shift" method="get" action="<?= e(url('stock/loaded')) ?>"><?php // in the table bar like Settings Alerts (the user, 2026-12-08: "Date and shift din") ?>
    <input class="input" type="date" name="date" value="<?= e($shift['date']) ?>" max="<?= e($now['date']) ?>" aria-label="Date">
    <span class="apple-seg" role="radiogroup" aria-label="Shift"><?php foreach (['day' => 'Day', 'night' => 'Night'] as $k => $name): ?><label><input type="radio" name="key" value="<?= $k ?>"<?= $shift['key'] === $k ? ' checked' : '' ?>><span><?= $name ?></span></label><?php endforeach; ?></span>
  </form>
  <div class="load-tools">
    <select class="input" id="load_line" aria-label="Line">
      <option value="">All lines</option>
<?php foreach ($lines as $l): ?>
      <option><?= e($l) ?></option>
<?php endforeach; ?>
    </select>
    <select class="input" id="load_machine" aria-label="Machine" hidden><?php // shown once a Line is picked (the user 2026-12-14) ?>
      <option value="">All machines</option>
<?php foreach ($machineGroups as $group => $codes): ?>
      <optgroup label="<?= e($group) ?>">
<?php foreach ($codes as $code): ?>
        <option value="<?= e(strtoupper($code)) ?>"><?= e($code) ?></option>
<?php endforeach; ?>
      </optgroup>
<?php endforeach; ?>
    </select>
    <input class="input" type="search" id="load_search" placeholder="Search machine, material, sack or MH" aria-label="Search the loads">
  </div>
  <span class="load-count text-xs text-muted" id="load_count" role="status"></span>
  </div>

<?php
$groups = array_fill_keys($lines, []);
foreach ($loads as $l) { $groups[$l['line']][] = $l; }
?>
  <div class="hist-list" id="load_rows" tabindex="0" aria-label="Loads">
<?php foreach (array_filter($groups) as $name => $rows): ?>
    <section class="load-group">
      <h2 class="hist-day"><?= e((string) $name) ?></h2>
<?php foreach ($rows as $l): ?>
      <article class="hist-item" data-line="<?= e($l['line']) ?>" data-machine="<?= e(strtoupper($l['machine'])) ?>">
        <div class="hist-body"><?php // what went in, then into which machine, then that it is loaded (the user 2026-12-17) ?>
          <b><?= e($l['name']) ?></b>
          <p class="text-xs text-muted"><?= e(implode(' · ', array_filter([['V' => 'Virgin', 'M' => 'Mixed', 'R' => 'Recycled'][$l['form']] ?? (string) $l['form'], $l['sack'] !== null ? 'sack ' . $l['sack'] : '']))) ?><?php if ($l['twice']): ?> · <span class="is-twice"><?= $l['twice'] === 'machines' ? '2+ machines' : 'again' ?></span><?php endif; ?></p>
        </div>
        <span class="load-arrow" aria-hidden="true">→</span>
        <b class="load-tile"><small>Machine</small><?= e($l['machine']) ?></b>
        <span class="hist-by"><?= who_badge($l['by']) ?></span>
        <div class="hist-kg"><b><?= number_format($l['kg'], 2) ?> kg</b><span class="load-done">✓ Loaded <?= e(date('H:i', strtotime($l['at']))) ?></span></div>
      </article>
<?php endforeach; ?>
    </section>
<?php endforeach; ?>
  </div>
  <p class="text-sm text-muted table-empty" id="load_none"<?= $loads ? ' hidden' : '' ?>><?= $loads ? 'No load matches.' : 'No sack was loaded in this shift.' ?></p>
  </div>
</div>
</div>
