<?php
// Production stock (option A3, the user 2026-12-04): rail | the molding area stock (3 totals, search, a row per material), the shift's movements under it (2026-12-08).
// A pressed Virgin / Recycled / Mixed card (?in=) swaps the pools table for what came in for that form (2026-12-08).
// Requires: $pools, $moves, $shift, $error, $in, $incoming (StockController::index).
$kg = fn (float $v) => $v == 0.0 ? '—' : number_format($v, 2);
$sum = fn (string $f) => array_sum(array_column($pools, $f));
$count = array_count_values(array_column($moves, 'action'));
$svg = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
$cards = [ // form => label, sub text, icon
    'V' => ['Virgin', 'out of Logistics, in Molding', '<path d="M9 3h6M10 3v6L5 19a1 1 0 0 0 .9 1.5h12.2A1 1 0 0 0 19 19l-5-10V3"/>'],
    'R' => ['Recycled', 'recycled stickers', '<path d="M21 12a9 9 0 0 1-15 6.7L3 16M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5M3 21v-5h5"/>'],
    'M' => ['Mixed', 'mixed stickers', '<path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/>'],
];
$now = Shift::current();
// this page, keeping the picked shift; $to adds ?in= and ?p=
$picked = isset($_GET['date']) ? ['date' => $shift['date'], 'key' => $shift['key']] : [];
$link = fn (array $to = []) => url('stock') . (($q = http_build_query($picked + $to)) === '' ? '' : '?' . $q);
$actionName = StockService::actionName(...);
$tab = ($_GET['tab'] ?? '') === 'moves' ? 'moves' : 'pools'; // the picked tab (stock.js keeps ?tab= in the address, the user chose small pill tabs 2026-12-15)
$tabs = fn () => '<div class="pill stock-tabs" role="tablist" aria-label="Stock sections">'
    . '<button type="button" role="tab" data-tab="pools" aria-selected="' . ($tab === 'pools' ? 'true' : 'false') . '">Production pools<span class="n">' . count($pools) . '</span></button>'
    . '<button type="button" role="tab" data-tab="moves" aria-selected="' . ($tab === 'moves' ? 'true' : 'false') . '">Movements<span class="n">' . count($moves) . '</span></button></div>';
?>
<div class="teams-page">
<?php $railActive = 'stock'; require __DIR__ . '/../partials/stock-rail.php'; ?>

<div class="stock-body">
<div class="teams-main stock-apple"><?php // Apple look, Teams rows (option A, the user 2026-12-17) ?>
  <div class="page-header">
    <div>
      <h1 class="page-title">Production stock</h1>
      <p class="text-sm text-muted">Material in the molding area, in kg (virgin, recycled, mixed)</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-ghost btn-sm" data-spin href="<?= e($link($in ? ['in' => $in, 'p' => $incoming['page'] ?? 1] : ($tab === 'moves' ? ['tab' => 'moves'] : []))) ?>"><svg <?= $svg ?>><path d="M21 12a9 9 0 1 1-2.6-6.4L21 8"/><path d="M21 3v5h-5"/></svg>Refresh</a>
      <?php $xlsx = ['label' => 'Excel', 'title' => 'Download stock', 'note' => 'Stock now: the kg of each material now. In and out: what came in and went out of each material, per Day and Night shift, between the dates.', 'action' => url('stock/excel'), 'choices' => ['name' => 'sheets', 'items' => [['both', 'Both sheets', 'Stock now + In and out', true], ['moves', 'In and out only', '', true], ['now', 'Stock now only', 'no dates', false]]], 'from' => date('Y-m-d', strtotime('-6 days')), 'to' => date('Y-m-d')]; require __DIR__ . '/../partials/xlsx-dialog.php'; ?>
    </div>
  </div>

<?php [$alertType, $alertMessage] = $error ? ['error', $error] : ['', '']; require __DIR__ . '/../components/alert.php'; ?>

  <div class="stock-kpis">
<?php foreach ($cards as $f => [$label, $sub, $icon]): ?>
    <a class="stock-kpi" href="<?= e($link($in === $f ? [] : ['in' => $f])) ?>"<?= $in === $f ? ' aria-current="true"' : '' ?>>
      <span class="stock-kpi-icon"><svg <?= $svg ?>><?= $icon ?></svg></span>
      <div><p class="text-sm text-muted"><?= $label ?></p><p class="stock-kpi-kg"><?= number_format($sum($f), 2) ?> kg</p><p class="text-xs text-muted"><?= $sub ?></p></div>
    </a>
<?php endforeach; ?>
  </div>

<div id="panel_pools"<?= $tab === 'moves' ? ' hidden' : '' ?>>
<?php if ($incoming): ?>
<?php $pageNo = $incoming['page']; $total = $incoming['total']; $pages = (int) ceil($total / StockService::IN_PAGE); $first = ($pageNo - 1) * StockService::IN_PAGE; ?>
  <div class="card history table-card" id="stock_in">
    <div class="table-bar">
      <?= $tabs() ?>
      <h2 class="stock-title">Coming in · <?= e($cards[$in][0]) ?></h2>
      <nav class="table-pager text-xs text-muted" aria-label="Pages">
        <span><?= $total ? ($first + 1) . '–' . min($total, $first + StockService::IN_PAGE) . ' of ' . $total : '0 rows' ?></span>
        <?php if ($pageNo > 1): ?><a href="<?= e($link(['in' => $in, 'p' => $pageNo - 1])) ?>" aria-label="Newer">‹</a><?php else: ?><span aria-hidden="true">‹</span><?php endif; ?>
        <span aria-current="page"><?= $pageNo ?></span>
        <?php if ($pageNo < $pages): ?><a href="<?= e($link(['in' => $in, 'p' => $pageNo + 1])) ?>" aria-label="Older">›</a><?php else: ?><span aria-hidden="true">›</span><?php endif; ?>
      </nav>
      <a class="btn btn-ghost btn-sm" href="<?= e($link()) ?>">Show all materials</a>
    </div>
<?php if ($incoming['rows']): ?>
    <table class="history-table stock-table">
      <thead><tr><th>Date</th><th>From</th><th>Material</th><th class="num">kg</th><th>Sack</th><th>MH</th></tr></thead>
      <tbody>
<?php foreach ($incoming['rows'] as $r): ?>
        <tr title="<?= e($r['note']) ?>">
          <td data-label="Date"><?= e(date('M j, H:i', strtotime($r['at']))) ?></td>
          <td data-label="From"><?= e($actionName($r['action'])) ?></td>
          <td data-label="Material"><?= e($r['name']) ?></td>
          <td data-label="kg" class="num"><?= number_format($r['kg'], 2) ?></td>
          <td data-label="Sack"><?= e($r['sack'] ?? '—') ?></td>
          <td data-label="MH"><?= who_badge($r['by']) ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
<?php else: ?>
    <p class="table-empty text-sm text-muted">Nothing recorded as coming in for <?= e($cards[$in][0]) ?>.</p>
<?php endif; ?>
  </div>
<?php else: ?>
  <div class="card history table-card">
  <div class="table-bar">
    <div id="stock_count"><?= $tabs() ?></div>
    <input class="input approval-search" type="search" id="stock_search" placeholder="Search material or type" aria-label="Search material">
    <span class="apple-seg" role="radiogroup" aria-label="View"><?php // Table (option A) or List and detail (option B), both kept (the user 2026-12-17); stock.js ?><?php foreach (['table' => 'Table', 'list' => 'List'] as $value => $name): ?><label><input type="radio" name="stock_view" value="<?= $value ?>"<?= $value === 'table' ? ' checked' : '' ?>><span><?= $name ?></span></label><?php endforeach; ?></span>
    <button type="button" class="btn btn-ghost btn-sm" id="stock_clear" hidden>Clear filters</button>
    <nav class="table-pager text-xs text-muted" id="stock_pager" aria-label="Pages"></nav>
  </div>
  <div class="pools-scroll" id="pools_scroll">
  <table class="history-table stock-table pools-table">
    <thead><tr><?php // each column name is a native dropdown (the user, 2026-12-08); stock.js fills Material / Type and applies them ?>
<?php foreach (['Material', 'Type', 'Virgin kg', 'Recycled kg', 'Mixed kg', 'Total kg'] as $col => $label): $num = $col > 1; ?>
      <th<?= $num ? ' class="num"' : '' ?>><label class="th-pick"><?= $label ?><select data-col="<?= $col ?>" data-kind="<?= $num ? 'num' : 'text' ?>" aria-label="<?= $label ?>: <?= $num ? 'sort or hide empty' : 'show only' ?>">
<?php if ($num): ?>
        <option value="">Normal order</option><option value="desc">Highest first</option><option value="asc">Lowest first</option><option value="has">Hide empty (—)</option>
<?php else: ?>
        <option value="">All</option>
<?php endif; ?>
      </select></label></th>
<?php endforeach; ?>
    </tr></thead>
    <tbody id="stock_rows">
<?php foreach ($pools as $p): ?>
      <tr>
        <td data-label="Material" data-type="<?= e(mb_substr((string) $p['type'], 0, 4)) ?>"><?= e($p['name']) ?></td>
        <td data-label="Type"><?= e($p['type']) ?></td>
        <td data-label="Virgin" class="num" data-v="<?= $p['V'] ?>"><?= $kg($p['V']) ?></td>
        <td data-label="Recycled" class="num" data-v="<?= $p['R'] ?>"><?= $kg($p['R']) ?></td>
        <td data-label="Mixed" class="num" data-v="<?= $p['M'] ?>"><?= $kg($p['M']) ?></td>
        <td data-label="Total" class="num" data-v="<?= $p['total'] ?>"><strong><?= number_format($p['total'], 2) ?></strong></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <div class="pools-split" id="pools_split" hidden>
    <div class="pools-list" id="pools_list"></div>
    <div class="pools-detail" id="pools_detail" aria-live="polite"></div>
  </div>
  <p class="text-sm text-muted table-empty" id="stock_none"<?= $pools ? ' hidden' : '' ?>><?= $pools ? 'No material matches.' : 'No material in the molding area.' ?></p>
  </div>
<?php endif; ?>
</div>

<aside class="teams-side stock-moves" aria-label="Movements"<?= $tab === 'pools' ? ' hidden' : '' ?>><?php // data table like the Record page (option A, the user 2026-12-15) ?>
  <div class="move-head">
  <?= $tabs() ?>
<?php if ($moves): // Machine + Material filter the table in the page (stock.js) ?>
  <div class="stock-pick">
<?php foreach (['machine' => 'Machine', 'name' => 'Material'] as $field => $all): $options = array_unique(array_filter(array_column($moves, $field))); natcasesort($options); ?>
    <select class="input mv-pick" id="move_<?= $field ?>" aria-label="<?= $all ?>">
      <option value=""><?= $all ?></option>
<?php foreach ($field === 'machine' ? StockService::byLine(array_values($options)) : ['' => $options] as $group => $values): ?>
<?php if ($group !== ''): // machines under their line ?>
      <optgroup label="<?= e($group) ?>">
<?php endif; ?>
<?php foreach ($values as $o): ?>
      <option><?= e($o) ?></option>
<?php endforeach; ?>
<?php if ($group !== ''): ?>
      </optgroup>
<?php endif; ?>
<?php endforeach; ?>
    </select>
<?php endforeach; ?>
  </div>
<?php endif; ?>
  <form class="stock-shift" method="get" action="<?= e(url('stock')) ?>">
    <?php if ($in): ?><input type="hidden" name="in" value="<?= e($in) ?>"><?php endif; ?>
    <input type="hidden" name="tab" value="moves">
    <input class="input" type="date" name="date" value="<?= e($shift['date']) ?>" max="<?= e($now['date']) ?>" aria-label="Date">
    <select class="input" name="key" aria-label="Shift">
      <option value="day"<?= $shift['key'] === 'day' ? ' selected' : '' ?>>Day</option>
      <option value="night"<?= $shift['key'] === 'night' ? ' selected' : '' ?>>Night</option>
    </select>
  </form>
  </div>
<?php if ($moves): ?>
  <p class="move-counts"><?php // press one to list only that action; All lists everything (stock.js) ?><button type="button" data-action="" aria-pressed="true">All <em><?= count($moves) ?></em></button><?php foreach ($count as $a => $n): ?><button type="button" data-action="<?= e($a) ?>" aria-pressed="false"><?= e($actionName($a)) ?> <em><?= $n ?></em></button><?php endforeach; ?></p>
  <div class="mv-scroll">
  <table class="mv-grid">
    <thead><tr><th>Time</th><th>Action</th><th>Material</th><th>Sack · by</th><th class="num">Kg</th><th class="num">Stock after</th></tr></thead>
    <tbody id="move_rows">
<?php foreach ($moves as $m): ?>
<?php // green came in, blue went out (Load, Mix out), amber anything else (Adjust)
      $tone = str_ends_with($m['action'], '_IN') ? 'in' : (in_array($m['action'], ['LOAD', 'MIX_OUT'], true) ? 'out' : 'adj');
      $sign = StockService::sign($m['action'], $m['note'], $m['kg']);
      $icon = ['in' => '<path d="M17 7 7 17M7 8v9h9"/>', 'out' => '<path d="M7 17 17 7M8 7h9v9"/>', 'adj' => '<path d="M4 8h10M18 8h2M4 16h2M10 16h10"/><circle cx="16" cy="8" r="2"/><circle cx="8" cy="16" r="2"/>'][$tone]; ?>
      <tr title="<?= e($m['note']) ?>" data-action="<?= e($m['action']) ?>" data-machine="<?= e($m['machine']) ?>" data-name="<?= e($m['name']) ?>">
        <td data-label="Time" class="mv-time"><?= e(date('H:i', strtotime($m['at']))) ?></td>
        <td data-label="Action"><span class="mv-act is-<?= $tone ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg><?= e($actionName($m['action'])) ?><?= $m['machine'] ? ' → ' . e($m['machine']) : '' ?></span></td>
        <td data-label="Material"><?= e($m['name']) ?></td>
        <td data-label="Sack · by"><?php if ($m['sack']): ?><span class="mv-time"><?= e($m['sack']) ?></span> <?php endif; ?><span class="text-xs text-muted"><?= e(($m['sack'] && $m['by'] ? '· ' : '') . (string) $m['by']) ?></span></td>
        <td data-label="Kg" class="num"><strong class="<?= [-1 => 'is-out', 0 => '', 1 => 'is-in'][$sign] ?>"><?= [-1 => '−', 0 => '', 1 => '+'][$sign] ?><?= number_format(abs($m['kg']), 2) ?></strong></td>
        <td data-label="Stock after" class="num"><?= number_format($m['left'], 2) ?><br><span class="text-xs text-muted"><?= e($cards[$m['form']][0] ?? $m['form']) ?></span></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="text-sm text-muted mv-none" id="move_none" role="status" hidden>No movement matches.</p>
  <p class="text-xs text-muted mv-foot" id="move_foot"><?= count($moves) ?> movements in this shift</p>
<?php else: ?>
  <div class="mv-empty"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 7h13l-3-3M17 17H4l3 3"/></svg><b>No movements in this shift</b><span class="text-xs text-muted">Loads, receipts and adjustments show here as they happen.</span></div>
<?php endif; ?>
</aside>
</div>
</div>
</div>
