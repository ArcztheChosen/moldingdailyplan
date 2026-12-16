<?php
// Output per line (the leaders' Excel; summary cards on top, the table looks like the sheet, the user 2026-12-16): one row per machine + part, DS / NS, OR %.
// Requires: $date, $today, $line, $lines, $table (OutputPerLine::forDate).
$columns = OutputPerLine::columns();
$format = function (array $c, string|int|float|null $v): string {
    return match (true) {
        $v === null => '',
        is_string($v) => e($v),
        $c['f'] === 'pct' => number_format($v, 1) . '%',
        $c['f'] === 'dec' => e((string) $v),
        default => number_format($v),
    };
};
$starts = ['day', 'ng_day_tech', 'ng_night_tech', 'target_plan', 'or_target', 'downtime', 'dt0', 'operator']; // a line before each group
$head = []; // per row: [label, columns, rows, gray, line before, number]
foreach (OutputPerLine::header() as $level => $list) {
    foreach ($list as [$label, $start, $cols, $rows]) {
        $c = $columns[$start];
        $head[$level][] = [$label, $cols, $rows, $cols === 1 && $c['v'] === 'downtime', in_array($c['v'], $starts, true), $cols === 1 && $c['f'] !== 'text'];
    }
}
?>
<div class="teams-page">
<?php $railActive = 'output'; require __DIR__ . '/../partials/' . (Auth::inArea('planner') ? 'plan' : 'stock') . '-rail.php'; ?>
<div class="teams-main">
  <div class="page-header">
    <div>
      <h1 class="page-title">Output per line<?php if ($date === $today): ?> <span class="badge badge-success output-live">Live</span><?php endif; ?></h1>
      <p class="text-sm text-muted"><?= e(date('l, F j', strtotime($date))) ?> · Day and Night shift</p>
    </div>
    <button type="button" class="btn btn-sm btn-outline output-expand output-refresh">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" width="16" height="16"><path d="M21 12a9 9 0 1 1-2.64-6.36M21 3v6h-6"/></svg>
        Refresh
      </button>
  </div>

<?php [$alertType, $alertMessage] = $table['error'] ? ['error', $table['error']] : ['', '']; require __DIR__ . '/../components/alert.php'; ?>

  <div class="output-toolbar">
    <nav class="pill stock-tabs" aria-label="Line">
<?php foreach ($lines as $l): ?>
      <a href="<?= e(url('output?' . http_build_query(['date' => $date, 'line' => $l]))) ?>"<?= $l === $line ? ' aria-current="true"' : '' ?>><?= e($l) ?></a>
<?php endforeach; ?>
    </nav>
    <div class="output-actions">
      <form method="get" action="<?= e(url('output')) ?>">
        <input type="hidden" name="line" value="<?= e($line) ?>">
        <input class="input" type="date" name="date" value="<?= e($date) ?>" max="<?= e($today) ?>" aria-label="Date" onchange="this.form.submit()">
      </form>
      <button type="button" class="btn btn-sm btn-outline output-expand output-full-btn">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" width="16" height="16"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg>
        Full screen
      </button>
      <a class="btn btn-sm btn-outline output-expand" aria-label="Download Excel (.xlsx)" href="<?= e(url('output/excel?' . http_build_query(['date' => $date, 'line' => $line]))) ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" width="16" height="16"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14"/></svg>
        .xlsx
      </a>
    </div>
  </div>

<?php if ($table['rows']): $t = $table['total']; $timed = count(array_filter($table['rows'], fn (array $r) => $r['per_day'] !== null)); $stopped = count(array_filter($table['rows'], fn (array $r) => ($r['downtime'] ?? 0) > 0)); ?>
  <div class="output-kpis">
    <div class="card output-kpi"><p>Total output</p><strong><?= number_format($t['total']) ?></strong><div class="output-split"><span>DS <b><?= number_format($t['day']) ?></b></span><span>NS <b><?= number_format($t['night']) ?></b></span></div></div>
    <div class="card output-kpi"><p>Plan per day</p><strong><?= number_format($t['per_day']) ?></strong><small><?= $timed ?> of <?= count($table['rows']) ?> runs with a cycle time</small></div>
    <div class="card output-kpi"><p>OR</p><strong><?= $t['or'] === null ? '—' : number_format($t['or'] * 100, 1) . '%' ?></strong><small>Target <?= number_format(OutputPerLine::config()['or_target'] * 100) ?>%</small><span class="output-bar" aria-hidden="true"><i style="width: <?= (int) round(min(1, $t['or'] ?? 0) * 100) ?>%"></i></span></div>
    <div class="card output-kpi"><p>Downtime</p><strong><?= e((string) round($t['downtime'] ?? 0, 2)) ?> h</strong><small><?= $stopped ?> machine<?= $stopped === 1 ? '' : 's' ?> with downtime</small></div>
  </div>
<?php endif; ?>

  <button type="button" class="btn btn-sm output-close" hidden>Exit full screen (Esc)</button>
  <div class="page-loading" role="status" aria-label="Loading" hidden><?php // the iPhone-style spinner of the Refresh button ?>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="2.5" x2="12" y2="7" transform="rotate(0 12 12)" opacity="0.13"/><line x1="12" y1="2.5" x2="12" y2="7" transform="rotate(45 12 12)" opacity="0.25"/><line x1="12" y1="2.5" x2="12" y2="7" transform="rotate(90 12 12)" opacity="0.38"/><line x1="12" y1="2.5" x2="12" y2="7" transform="rotate(135 12 12)" opacity="0.50"/><line x1="12" y1="2.5" x2="12" y2="7" transform="rotate(180 12 12)" opacity="0.63"/><line x1="12" y1="2.5" x2="12" y2="7" transform="rotate(225 12 12)" opacity="0.75"/><line x1="12" y1="2.5" x2="12" y2="7" transform="rotate(270 12 12)" opacity="0.88"/><line x1="12" y1="2.5" x2="12" y2="7" transform="rotate(315 12 12)" opacity="1.00"/></svg>
  </div>
  <div class="card history table-card output-card">
    <table class="history-table output-table">
      <thead>
<?php foreach ($head as $level => $cells): ?>
        <tr><?php if ($level === 0): ?><th rowspan="3"><?= e(mb_strtoupper($line)) ?><br><small><?= e(date('n/j/Y', strtotime($date))) ?></small></th><?php endif; ?>
<?php foreach ($cells as [$label, $cols, $rowspan, $gray, $sep, $isNum]): $class = trim(($gray ? 'gray ' : ($cols > 1 ? 'group ' : '')) . ($sep ? 'sep ' : '') . ($isNum ? 'num' : '')); ?>
          <th colspan="<?= $cols ?>" rowspan="<?= $rowspan ?>"<?= $class !== '' ? ' class="' . $class . '"' : '' ?>><?= e($label) ?></th>
<?php endforeach; ?>
        </tr>
<?php endforeach; ?>
      </thead>
      <tbody>
<?php foreach ($table['rows'] as $r): $conv = !empty($r['ds_conv']); // converted in the Day shift: green like the sheet ?>
        <tr>
          <th scope="row"><?= e($r['machine']) ?></th>
<?php foreach ($columns as $c): $v = OutputPerLine::value($c, $r); $class = trim(($c['f'] !== 'text' ? 'num ' : '') . ($c['v'] === 'downtime' ? 'gray ' : '') . (str_starts_with((string) $c['v'], 'down_') ? 'wrap ' : '') . ($c['v'] === 'part_name' ? 'name ' : '') . (in_array($c['v'], ['part_name', 'code'], true) ? 'part ' . ($conv ? 'conv ' : '') : '') . (in_array($c['v'], $starts, true) ? 'sep ' : '') . (OutputPerLine::isLow($c, $v) ? 'low' : '')); ?>
          <td<?= $class !== '' ? ' class="' . $class . '"' : '' ?>><?= $format($c, $v) ?><?php if ($c['v'] === 'code' && !$r['planned']): ?> <span class="history-result">Not in plan</span><?php endif; ?></td>
<?php endforeach; ?>
        </tr>
<?php endforeach; ?>
      </tbody>
<?php if ($table['rows']): ?>
      <tfoot>
        <tr><th></th>
<?php foreach ($columns as $c): ?>
          <td class="<?= $c['v'] === 'part_name' ? 'name' : (($c['f'] !== 'text' ? 'num ' : '') . ($c['v'] === 'downtime' ? 'gray sep' : (in_array($c['v'], $starts, true) ? 'sep' : ''))) ?>"><?= $format($c, OutputPerLine::totalValue($c, $table['rows'], $table['total']['or'])) ?></td>
<?php endforeach; ?>
        </tr>
      </tfoot>
<?php endif; ?>
    </table>
<?php if (!$table['rows']): ?>
    <p class="text-sm text-muted table-empty">No plan and no output for <?= e($line) ?> on this date.</p>
<?php endif; ?>
  </div>
  <p class="text-xs text-muted">OR = output ÷ plan per day. Plan per day = hours × (3600 ÷ cycle time) × cavity, from the packed boxes: 12 hours a shift, the running shift only the hours passed. Conversion and stoppage hours are not taken off. An empty cell = nothing recorded. Red = under the target.</p>
</div>
</div>
