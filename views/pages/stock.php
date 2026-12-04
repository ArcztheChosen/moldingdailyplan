<?php
// Production stock (option A3, the user 2026-12-04): rail | the molding area stock (3 totals, search, a row per material) | the shift's movements.
// Requires: $pools, $moves, $shift, $error (StockController::index).
$kg = fn (float $v) => $v == 0.0 ? '—' : number_format($v, 2);
$sum = fn (string $f) => array_sum(array_column($pools, $f));
$actions = ['TRANSFER_IN' => 'Transfer in', 'MIX_OUT' => 'Mix out', 'MIX_IN' => 'Mix in', 'LOAD' => 'Load'];
$count = array_count_values(array_column($moves, 'action'));
$svg = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
$cards = [ // form => label, sub text, icon
    'V' => ['Virgin', 'out of Logistics, in Molding', '<path d="M9 3h6M10 3v6L5 19a1 1 0 0 0 .9 1.5h12.2A1 1 0 0 0 19 19l-5-10V3"/>'],
    'R' => ['Recycled', 'recycled stickers', '<path d="M21 12a9 9 0 0 1-15 6.7L3 16M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5M3 21v-5h5"/>'],
    'M' => ['Mixed', 'mixed stickers', '<path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/>'],
];
$now = Shift::current();
?>
<div class="teams-page">
<?php $railActive = 'stock'; require __DIR__ . '/../partials/stock-rail.php'; ?>

<div class="stock-body">
<div class="teams-main">
  <div class="page-header">
    <div>
      <h1 class="page-title">Production stock</h1>
      <p class="text-sm text-muted">Material in the molding area, in kg (virgin, recycled, mixed)</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('stock') . (isset($_GET['date']) ? '?' . http_build_query(['date' => $shift['date'], 'key' => $shift['key']]) : '')) ?>"><svg <?= $svg ?>><path d="M21 12a9 9 0 1 1-2.6-6.4L21 8"/><path d="M21 3v5h-5"/></svg>Refresh</a>
  </div>

<?php [$alertType, $alertMessage] = $error ? ['error', $error] : ['', '']; require __DIR__ . '/../components/alert.php'; ?>

  <div class="stock-kpis">
<?php foreach ($cards as $f => [$label, $sub, $icon]): ?>
    <div class="stock-kpi">
      <span class="stock-kpi-icon"><svg <?= $svg ?>><?= $icon ?></svg></span>
      <div><p class="text-sm text-muted"><?= $label ?></p><p class="stock-kpi-kg"><?= number_format($sum($f), 2) ?> kg</p><p class="text-xs text-muted"><?= $sub ?></p></div>
    </div>
<?php endforeach; ?>
  </div>

  <input class="input stock-search" type="search" id="stock_search" placeholder="Search material or type, e.g. ABS TLAC" aria-label="Search material">

  <h2 class="stock-title" id="stock_count">Production pools · <?= count($pools) ?> material<?= count($pools) === 1 ? '' : 's' ?></h2>
  <table class="history-table stock-table">
    <thead><tr><th>Material</th><th>Type</th><th class="num">Virgin kg</th><th class="num">Recycled kg</th><th class="num">Mixed kg</th><th class="num">Total kg</th></tr></thead>
    <tbody id="stock_rows">
<?php foreach ($pools as $p): ?>
      <tr>
        <td data-label="Material"><?= e($p['name']) ?></td>
        <td data-label="Type"><?= e($p['type']) ?></td>
        <td data-label="Virgin" class="num"><?= $kg($p['V']) ?></td>
        <td data-label="Recycled" class="num"><?= $kg($p['R']) ?></td>
        <td data-label="Mixed" class="num"><?= $kg($p['M']) ?></td>
        <td data-label="Total" class="num"><strong><?= number_format($p['total'], 2) ?></strong></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  <p class="text-sm text-muted" id="stock_none"<?= $pools ? ' hidden' : '' ?>><?= $pools ? 'No material matches the search.' : 'No material in the molding area.' ?></p>
</div>

<aside class="teams-side stock-moves" aria-label="Movements">
  <form class="stock-shift" method="get" action="<?= e(url('stock')) ?>">
    <input class="input" type="date" name="date" value="<?= e($shift['date']) ?>" max="<?= e($now['date']) ?>" aria-label="Date">
    <select class="input" name="key" aria-label="Shift">
      <option value="day"<?= $shift['key'] === 'day' ? ' selected' : '' ?>>Day</option>
      <option value="night"<?= $shift['key'] === 'night' ? ' selected' : '' ?>>Night</option>
    </select>
  </form>
  <h2 class="stock-title">Movements · <?= e(date('M j', strtotime($shift['date'])) . ' ' . ($shift['key'] === 'day' ? 'Day' : 'Night')) ?></h2>
  <p class="text-sm text-muted"><?= $moves ? e(implode(' · ', array_map(fn ($a, $n) => ($actions[$a] ?? ucfirst(strtolower(str_replace('_', ' ', $a)))) . ' ' . $n, array_keys($count), $count))) : 'No movements in this shift.' ?></p>
  <ul class="stock-feed">
<?php foreach ($moves as $m): ?>
    <li title="<?= e($m['note']) ?>">
      <strong><?= e(date('H:i', strtotime($m['at']))) ?> <?= e($actions[$m['action']] ?? ucfirst(strtolower(str_replace('_', ' ', $m['action'])))) ?></strong>
      <span class="text-sm text-muted"><?= e($m['name']) ?> · <?= e($m['form']) ?> · <?= number_format($m['kg'], 2) ?> kg<?= $m['machine'] ? ' → ' . e($m['machine']) : '' ?></span>
      <span class="text-xs text-muted"><?= $m['sack'] ? 'Sack ' . e($m['sack']) : e($m['note']) ?><?= $m['by'] ? ' · ' . e($m['by']) : '' ?></span>
    </li>
<?php endforeach; ?>
  </ul>
</aside>
</div>
</div>
