<?php
// Stock -> History (the user, 2026-12-08): every molding area movement of a date range in one table, 10 a page, and
// the same rows as an Excel file. Requires: $f (the filters), $history, $actions, $machines, $error (StockController::history).
$forms = ['V' => 'Virgin', 'M' => 'Mixed', 'R' => 'Recycled'];
$query = array_filter($f, fn (string $v) => $v !== '');
$link = fn (int $to) => url('stock/history?' . http_build_query($query + ['p' => $to]));
$total = $history['total'];
$pageNo = $history['page'];
$pages = max(1, (int) ceil($total / StockService::IN_PAGE));
$first = ($pageNo - 1) * StockService::IN_PAGE;
$arrow = fn (bool $on, int $to, string $mark, string $label) => $on ? '<a href="' . e($link($to)) . '" aria-label="' . $label . '">' . $mark . '</a>' : '<span aria-hidden="true">' . $mark . '</span>';
$pick = function (string $name, string $label, string $all, array $options) use ($f): void {
    echo '<select class="input" name="' . $name . '" aria-label="' . $label . '"><option value="">' . $all . '</option>';
    $option = fn ($value, $text) => '<option value="' . e((string) $value) . '"' . ((string) $value === $f[$name] ? ' selected' : '') . '>' . e((string) $text) . '</option>';
    foreach ($options as $value => $text) {
        if (is_array($text)) { // machines by line: a group named after the line
            echo '<optgroup label="' . e((string) $value) . '">' . implode('', array_map(fn ($code) => $option($code, $code), $text)) . '</optgroup>';
        } else {
            echo $option($value, $text);
        }
    }
    echo '</select>';
};
?>
<div class="teams-page">
<?php $railActive = 'history'; require __DIR__ . '/../partials/stock-rail.php'; ?>
<div class="teams-main">
  <div class="page-header">
    <div>
      <h1 class="page-title">History</h1>
      <p class="text-sm text-muted">Every movement of the molding area stock. The Excel file has the rows picked here.</p>
    </div>
    <a class="btn btn-sm" href="<?= e(url('stock/history/excel?' . http_build_query($query))) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M8 11l4 4 4-4"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>Download Excel</a>
  </div>

<?php [$alertType, $alertMessage] = $error ? ['error', $error] : ['', '']; require __DIR__ . '/../components/alert.php'; ?>

  <div class="card history table-card">
    <div class="table-bar">
      <form class="history-pick" method="get" action="<?= e(url('stock/history')) ?>">
        <label class="text-xs text-muted">From <input class="input" type="date" name="from" value="<?= e($f['from']) ?>"></label>
        <label class="text-xs text-muted">To <input class="input" type="date" name="to" value="<?= e($f['to']) ?>"></label>
<?php $pick('action', 'Action', 'All actions', array_combine($actions, array_map([StockService::class, 'actionName'], $actions))); ?>
<?php $pick('form', 'Form', 'All forms', $forms); ?>
<?php $pick('machine', 'Machine', 'All machines', $machines); ?>
        <span class="search-field"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg><input class="input" type="search" name="q" value="<?= e($f['q']) ?>" maxlength="60" placeholder="Search material, sack, By or note" aria-label="Search"></span><?php // a search icon inside the box (the user 2026-12-10) ?>
        <noscript><button class="btn btn-sm" type="submit">Show</button></noscript>
      </form>
      <nav class="table-pager text-xs text-muted" aria-label="Pages"><span><?= $total ? ($first + 1) . '–' . min($total, $first + StockService::IN_PAGE) . ' of ' . $total : '0 rows' ?></span><?= $arrow($pageNo > 1, $pageNo - 1, '‹', 'Newer') ?><span aria-current="page"><?= $pageNo ?></span><?= $arrow($pageNo < $pages, $pageNo + 1, '›', 'Older') ?></nav>
    </div>

    <table class="history-table stock-table">
      <thead><tr><th>Time</th><th>Material</th><th>Form</th><th>Action</th><th class="num">kg</th><th class="num">Stock after</th><th>Machine</th><th>Sack</th><th>By</th><th>Note</th></tr></thead>
      <tbody>
<?php foreach ($history['rows'] as $r): $sign = StockService::sign($r['action'], $r['note'], $r['kg']); ?>
        <tr>
          <td data-label="Time"><?= e(date('M j H:i', strtotime($r['at']))) ?></td>
          <td data-label="Material"><?= e($r['name']) ?></td>
          <td data-label="Form"><?= e($forms[$r['form']] ?? $r['form']) ?></td>
          <td data-label="Action"><?= e(StockService::actionName($r['action'])) ?></td>
          <td data-label="kg" class="num<?= $sign < 0 ? ' is-out' : ($sign > 0 ? ' is-in' : '') ?>"><?= $sign < 0 ? '−' : ($sign > 0 ? '+' : '') ?><?= number_format(abs($r['kg']), 2) ?></td>
          <td data-label="Stock after" class="num"><?= number_format($r['left'], 2) ?></td>
          <td data-label="Machine"><?= e($r['machine'] ?? '—') ?></td>
          <td data-label="Sack"><?= e($r['sack'] ?? '—') ?></td>
          <td data-label="By"><?= who_badge($r['by']) ?></td>
          <td data-label="Note" class="text-muted"><?= e($r['note'] !== '' ? $r['note'] : '—') ?></td>
        </tr>
<?php endforeach; ?>
<?php if ($history['rows'] === [] && !$error): ?>
        <tr><td colspan="10" class="text-muted">No movement in these dates.</td></tr>
<?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</div>
<script>
  // a date or a pick shows at once, like the other Stock pages (Enter does it for the search)
  document.querySelector('.history-pick').addEventListener('change', (e) => e.currentTarget.requestSubmit());
</script>
