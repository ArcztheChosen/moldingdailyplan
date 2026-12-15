<?php
// Different from plan · record (the user, 2026-12-15; admins only): every machine that was different from the plan, recorded by the
// every-minute job (migration 046). One card in the shadcn "interactive bar chart" style (the user chose it): the period toggle group
// (Today, 7 days, 30 days, This year) above thin bars; then the table with the Status tabs (All / Open / Plan changed) with the Line / Machine filters, 10 a page, and the Excel.
// Requires: $f (filters), $summary (null = migration 046 not run), $counts (tabs, ignore Status), $series, $rows, $pageNo, $machines.
$query = array_filter($f, fn (string $v) => $v !== '');
$total = $summary['total'] ?? 0;
$pages = max(1, (int) ceil($total / MismatchRecord::PAGE));
$first = ($pageNo - 1) * MismatchRecord::PAGE;
$tab = ($_GET['tab'] ?? '') === 'chart' ? 'chart' : 'records'; // Records is the default tab (the user 2026-12-15)
$to = fn (array $over) => url('dashboard/record?' . http_build_query(array_filter(array_merge($f, ['tab' => $tab === 'chart' ? 'chart' : ''], $over), fn (string $v) => $v !== '')));
$link = fn (int $n) => $to(['p' => (string) $n]);
$pick = function (string $name, string $label, string $all, array $options) use ($f): void {
    echo '<select class="input rec-pick' . ($f[$name] !== '' ? ' is-set' : '') . '" name="' . $name . '" aria-label="' . $label . '"><option value="">' . $all . '</option>';
    foreach ($options as $value => $text) {
        echo '<option value="' . e((string) $value) . '"' . ((string) $value === $f[$name] ? ' selected' : '') . '>' . e((string) $text) . '</option>';
    }
    echo '</select>';
};
$tabs = ['' => ['All', $counts['total'] ?? 0], 'open' => ['Open', $counts['open'] ?? 0], 'fixed' => ['Plan changed', $counts['fixed'] ?? 0]];
$peak = max(1, ...array_map(fn (array $b) => $b[1] + $b[2], $series ?: [['', 0, 0]]));
$every = max(1, (int) ceil(count($series) / 6)); // about six labels under the bars
$topLine = $counts && $counts['lines'] ? array_key_first($counts['lines']) : null;
?>
<div class="teams-page">
<?php $railActive = 'record'; require __DIR__ . '/../partials/' . (Auth::inArea('planner') ? 'plan' : 'stock') . '-rail.php'; ?>
<div class="teams-main">
<?php
[$alertType, $alertMessage] = $summary === null ? ['warning', 'Run database/migrations/046_mismatch_log.sql in phpMyAdmin first. Nothing is recorded until then.'] : ['', ''];
require __DIR__ . '/../components/alert.php';
?>
<?php if ($summary): ?>
  <div class="rec-top">
    <nav class="pill stock-tabs" aria-label="View">
      <a href="<?= e($to(['tab' => 'chart'])) ?>"<?= $tab === 'chart' ? ' aria-current="true"' : '' ?>>Chart</a>
      <a href="<?= e($to(['tab' => ''])) ?>"<?= $tab === 'records' ? ' aria-current="true"' : '' ?>>Records<span class="n<?= ($counts['open'] ?? 0) ? ' is-bad' : '' ?>"><?= (int) ($counts['open'] ?? 0) ?></span></a>
    </nav>
      <nav class="rec-seg" aria-label="Period">
<?php foreach (MismatchRecord::RANGES as $key => $name): ?>
        <a href="<?= e($to(['range' => (string) $key, 'p' => ''])) ?>"<?= $f['range'] === (string) $key ? ' aria-current="true"' : '' ?>><?= e($name) ?></a>
<?php endforeach; ?>
      </nav>
  </div>
  <section class="card rec-chart" aria-label="Different from plan per period"<?= $tab === 'chart' ? '' : ' hidden' ?>>
    <div class="rec-head">
      <div class="rec-title"><b>Different from plan</b><span class="text-xs text-muted">Machines that did not match the plan · <?= e(strtolower((string) (MismatchRecord::RANGES[$f['range']] ?? ""))) ?></span></div>
    </div>
    <div class="rec-plot" role="img" aria-label="<?= (int) ($counts['total'] ?? 0) ?> times in this period">
<?php foreach ($series as [$label, $fixed, $open]): ?>
      <div class="rec-col" title="<?= e($label) ?>: <?= $fixed ?> plan changed, <?= $open ?> open">
<?php if ($open): ?><i class="rec-open" style="height: <?= round($open / $peak * 100, 1) ?>%"></i><?php endif; ?>
<?php if ($fixed): ?><i class="rec-fixed" style="height: <?= round($fixed / $peak * 100, 1) ?>%"></i><?php endif; ?>
      </div>
<?php endforeach; ?>
<?php if (empty($counts['total'])): ?>
      <div class="rec-zero"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg><b>Nothing different from the plan</b><span>Every machine matched the plan in this period.</span></div>
<?php endif; ?>
    </div>
    <div class="rec-axis text-xs text-muted" aria-hidden="true"><?php foreach ($series as $i => [$label]): ?><span><?= $i % $every === 0 ? e($label) : '' ?></span><?php endforeach; ?></div>
    <div class="rec-foot text-xs text-muted">
      <span class="rec-key"><i class="rec-fixed"></i>Plan changed</span><span class="rec-key"><i class="rec-open"></i>Open</span>
      <span class="rec-note"><?= $topLine !== null ? e($topLine) . ' had the most this period: ' . (int) $counts['lines'][$topLine] . ' times. ' : '' ?><?= (int) ($counts['machines'] ?? 0) ?> machines affected.<?= $summary['since'] ? ' Recording since ' . e(date('M j, Y', strtotime($summary['since']))) . '.' : '' ?></span>
    </div>
  </section>

  <div class="card rec-table"<?= $tab === 'records' ? '' : ' hidden' ?>>
    <div class="rec-tools">
      <nav class="pill stock-tabs rec-status" aria-label="Status">
<?php foreach ($tabs as $status => [$name, $n]): ?>
        <a href="<?= e($to(['status' => (string) $status, 'p' => ''])) ?>"<?= $f['status'] === (string) $status ? ' aria-current="true"' : '' ?>><?= e($name) ?><span class="n<?= $status === 'open' && $n ? ' is-bad' : '' ?>"><?= (int) $n ?></span></a>
<?php endforeach; ?>
      </nav>
      <form class="rec-form" method="get" action="<?= e(url('dashboard/record')) ?>">
        <input type="hidden" name="range" value="<?= e($f['range']) ?>"><input type="hidden" name="status" value="<?= e($f['status']) ?>">
        <label class="rec-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input class="input" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search part code..." aria-label="Search part code"></label>
<?php $pick('line', 'Line', 'Line', array_combine(array_keys($machines), array_keys($machines))); ?>
<?php if (isset($machines[$f['line']])) { $pick('machine', 'Machine', 'Machine', array_combine($machines[$f['line']], $machines[$f['line']])); } // Line first, then its machines ?>
        <noscript><button class="btn btn-sm" type="submit">Show</button></noscript>
      </form>
      <a class="btn btn-sm btn-outline" href="<?= e(url('dashboard/record/excel?' . http_build_query($query))) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M8 11l4 4 4-4"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>Download Excel</a>
    </div>

    <div class="rec-scroll">
    <table class="rec-grid">
      <thead><tr><th>Machine</th><th>Part Code</th><th>Plan material → Loaded</th><th>Why</th><th>When</th><th>Status</th></tr></thead>
      <tbody>
<?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="Machine"><b><?= e($r['machine']) ?></b> <span class="text-xs text-muted"><?= e($r['line']) ?></span></td>
          <td data-label="Part Code" class="rec-code" title="<?= e((string) $r['part_name']) ?>"><?= e((string) ($r['part_code'] ?? '—')) ?></td>
          <td data-label="Material"><?= e((string) ($r['plan_material'] ?? '—')) ?><span class="rec-arrow" aria-label="loaded">→</span><b class="rec-bad"><?= e((string) ($r['loaded_material'] ?? '—')) ?></b></td>
          <td data-label="Why"><span class="rec-tag"><?= e(MismatchRecord::whyLabel($r['why'])) ?></span></td>
          <td data-label="When" class="rec-two"><?= e(date('M j', strtotime($r['shift_date']))) ?> · <?= $r['shift'] === Shift::NIGHT ? 'Night' : 'Day' ?><br><span class="text-xs text-muted"><?= e(date('H:i', strtotime($r['first_seen']))) ?></span></td>
          <td data-label="Status" class="rec-two">
<?php if ($r['fixed_at'] === null): ?>
            <span class="rec-st is-open"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke-dasharray="3 3.4"/></svg>Open</span>
<?php else: ?>
            <span class="rec-st is-fixed"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>Plan changed</span><br><span class="text-xs text-muted rec-by"><?= e(trim((string) $r['fixed_by'])) ?><?= trim((string) $r['fixed_by']) !== '' ? ' · ' : '' ?><?= e(date('H:i', strtotime($r['fixed_at']))) ?></span>
<?php endif; ?>
          </td>
        </tr>
<?php endforeach; ?>
<?php if (!$rows): ?>
        <tr><td colspan="6" class="text-muted rec-empty">Nothing recorded in this period<?= $f['line'] !== '' || $f['status'] !== '' || $f['q'] !== '' ? ' for these filters' : '' ?>.</td></tr>
<?php endif; ?>
      </tbody>
    </table>
    </div>

    <nav class="rec-foot2 text-xs text-muted" aria-label="Pages">
      <span><?= $total ? ($first + 1) . '–' . min($total, $first + MismatchRecord::PAGE) . ' of ' . $total . ' rows' : '0 rows' ?></span>
      <span class="rec-pages">Page <?= $pageNo ?> of <?= $pages ?>
<?php
$btn = fn (bool $on, int $n, string $path, string $label) => ($on ? '<a class="rec-ib" href="' . e($link($n)) . '"' : '<span class="rec-ib is-off" aria-hidden="true"') . ($on ? ' aria-label="' . $label . '"' : '') . '><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>' . ($on ? '</a>' : '</span>');
echo $btn($pageNo > 1, 1, '<path d="m11 17-5-5 5-5M18 17l-5-5 5-5"/>', 'First page'), $btn($pageNo > 1, $pageNo - 1, '<path d="m15 18-6-6 6-6"/>', 'Newer'), $btn($pageNo < $pages, $pageNo + 1, '<path d="m9 18 6-6-6-6"/>', 'Older'), $btn($pageNo < $pages, $pages, '<path d="m13 17 5-5-5-5M6 17l5-5-5-5"/>', 'Last page');
?>
      </span>
    </nav>
  </div>
<?php endif; ?>
</div>
</div>
<script>
  // a pick shows at once, like the Stock History page
  document.querySelector('.history-pick')?.addEventListener('change', (e) => { if (e.target.name === 'line') e.currentTarget.elements.machine && (e.currentTarget.elements.machine.value = ''); e.currentTarget.requestSubmit(); });
</script>
