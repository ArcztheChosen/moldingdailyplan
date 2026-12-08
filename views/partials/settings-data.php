<?php
// Settings -> Data (layout A): the tables on the left, the picked one on the right. $d = DataBrowser::view, $menu, $edit
// (the row being edited: an id, 0 = a new one, null = none), $dataError. Uses $pager of settings.php.
$pageNo = $d['pageNo']; // $pager reads it
$link = function (array $change = []) use ($d): string {
    $query = ['tab' => 'data', 't' => $d['key'], 'q' => $d['q'], 'sort' => $d['sort'], 'dir' => $d['sort'] === null ? null : $d['dir'], 'f' => $d['filters'], 'page' => $d['pageNo']];
    $query = array_filter(array_merge($query, $change), fn ($v) => $v !== null && $v !== '' && $v !== []);

    return url('settings?' . http_build_query($query));
};
$canEdit = $d['group'] === 'edit' && $d['error'] === null;
$show = function (string $col, $value) use ($d): string {
    $text = $d['lookups'][$col][$value ?? ''] ?? $value;

    return (string) $text === '' ? '—' : (string) $text;
};
// the inputs of the row being added or changed; they belong to the form under the table
$inputs = function (?array $row) use ($d): void {
    foreach ($d['columns'] as $col => [$heading]) {
        echo '<td data-label="' . e($heading) . '">';
        if ($col === 'code') {
            echo $row === null ? '<input class="input" form="data_row" name="code" maxlength="30" required autofocus aria-label="Code">' : e((string) $row['code']);
        } elseif ($col === 'sort_order') {
            echo '<input class="input" form="data_row" type="number" name="sort_order" min="0" max="65535" required value="' . (int) ($row['sort_order'] ?? 0) . '" aria-label="Order">';
        } else {
            $options = DataBrowser::lookup($col === 'line_id' ? 'lines' : 'yesno');
            $now = $row[$col] ?? ($col === 'is_active' ? 1 : '');
            echo '<select class="input" form="data_row" name="' . e($col) . '" aria-label="' . e($heading) . '">';
            foreach ($options as $value => $name) {
                echo '<option value="' . e((string) $value) . '"' . ((string) $value === (string) $now ? ' selected' : '') . '>' . e((string) $name) . '</option>';
            }
            echo '</select>';
        }
        echo '</td>';
    }
};
?>
<h2 class="settings-title">Data</h2>
<p class="text-sm text-muted settings-sub">Every table the system reads, and where it is kept.</p>
<div class="data-layout">
  <nav class="data-list" aria-label="Tables">
<?php foreach (DataBrowser::GROUPS as $group => $groupName): ?>
    <p class="data-group"><?= e($groupName) ?></p>
<?php foreach ($menu as $key => [$name, $in]): if ($in !== $group) { continue; } ?>
    <a href="<?= e(url('settings?tab=data&t=' . $key)) ?>"<?= $key === $d['key'] ? ' aria-current="page"' : '' ?>><?= e($name) ?></a>
<?php endforeach; ?>
<?php endforeach; ?>
  </nav>
  <div class="data-main">
<?php if ($dataError !== null): ?>
    <div class="alert" data-type="error" role="alert"><?= e($dataError) ?></div>
<?php endif; ?>
    <div class="card history table-card">
      <div class="table-bar">
        <div>
          <h3 class="stock-title"><?= e($d['label']) ?> · <?= (int) $d['total'] ?></h3>
          <p class="text-xs text-muted"><?= e($d['source']) ?></p>
        </div>
        <form method="get" action="<?= e(url('settings')) ?>" role="search">
          <input type="hidden" name="tab" value="data">
          <input type="hidden" name="t" value="<?= e($d['key']) ?>">
          <input class="input data-search" type="search" name="q" value="<?= e($d['q']) ?>" maxlength="60" placeholder="Search, then Enter" aria-label="Search <?= e($d['label']) ?>">
        </form>
<?php if ($d['q'] !== '' || $d['filters'] !== [] || $d['sort'] !== null): ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('settings?tab=data&t=' . $d['key'])) ?>">Clear filters</a>
<?php endif; ?>
<?php if ($canEdit): ?>
        <a class="btn btn-outline btn-sm" href="<?= e($link(['edit' => 0])) ?>">Add</a>
<?php endif; ?>
<?php if ($d['page'] !== null): ?>
        <a class="btn btn-outline btn-sm" href="<?= e(url($d['page'])) ?>">Edit on its page</a>
<?php endif; ?>
        <?= $pager($d['total'], fn (int $to) => $link(['page' => $to]), 'rows') ?>
      </div>
<?php if ($d['error'] !== null): ?>
      <p class="text-sm text-muted data-note"><?= e($d['error']) ?></p>
<?php else: ?>
      <div class="data-scroll">
      <table class="history-table pools-table">
        <thead><tr>
<?php foreach ($d['columns'] as $col => [$heading]):
    $on = isset($d['filters'][$col]) ? 'only' : ($d['sort'] === $col ? $d['dir'] : ''); ?>
          <th data-on="<?= e($on) ?>">
            <label class="th-pick"><?= e($heading) ?>
              <select data-go aria-label="<?= e($heading) ?>: sort or show only">
                <option value="" selected disabled><?= e($heading) ?></option>
                <option value="<?= e($link(['sort' => $col, 'dir' => 'asc', 'page' => 1])) ?>">Sort A to Z</option>
                <option value="<?= e($link(['sort' => $col, 'dir' => 'desc', 'page' => 1])) ?>">Sort Z to A</option>
<?php if (!empty($d['options'][$col])): ?>
                <optgroup label="Show only">
                  <option value="<?= e($link(['f' => array_diff_key($d['filters'], [$col => true]), 'page' => 1])) ?>">All</option>
<?php foreach ($d['options'][$col] as $value => $name): ?>
                  <option value="<?= e($link(['f' => [$col => (string) $value] + $d['filters'], 'page' => 1])) ?>"><?= e($name) ?></option>
<?php endforeach; ?>
                </optgroup>
<?php endif; ?>
              </select>
            </label>
          </th>
<?php endforeach; ?>
<?php if ($canEdit): ?>
          <th><span class="sr-only">Edit</span></th>
<?php endif; ?>
        </tr></thead>
        <tbody>
<?php if ($canEdit && $edit === 0): ?>
          <tr class="data-editing"><?php $inputs(null); ?><td></td></tr>
<?php endif; ?>
<?php foreach ($d['rows'] as $row): ?>
<?php if ($canEdit && $edit === (int) $row['id']): ?>
          <tr class="data-editing"><?php $inputs($row); ?><td></td></tr>
<?php else: ?>
          <tr>
<?php foreach ($d['columns'] as $col => [$heading]): ?>
            <td data-label="<?= e($heading) ?>"><?= e($show($col, $row[$col])) ?></td>
<?php endforeach; ?>
<?php if ($canEdit): ?>
            <td><a href="<?= e($link(['edit' => (int) $row['id']])) ?>" aria-label="Edit <?= e((string) $row['code']) ?>">Edit</a></td>
<?php endif; ?>
          </tr>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($d['rows'] === [] && $edit !== 0): ?>
          <tr><td colspan="<?= count($d['columns']) + ($canEdit ? 1 : 0) ?>" class="text-muted">Nothing found.</td></tr>
<?php endif; ?>
        </tbody>
      </table>
      </div>
<?php if ($canEdit && $edit !== null): ?>
      <form class="data-save" id="data_row" method="post" action="<?= e(url('settings/data/save')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $edit ?>">
        <input type="hidden" name="back" value="<?= e(http_build_query(array_filter(['q' => $d['q'], 'page' => $d['pageNo']]))) ?>">
        <button class="btn btn-sm" type="submit">Save machine</button>
        <a class="btn btn-ghost btn-sm" href="<?= e($link()) ?>">Cancel</a>
        <span class="text-xs text-muted"><?= $edit === 0 ? 'Check the code well: it cannot be changed after saving.' : 'The code stays. Active "No" takes the machine off the Plan and the Dashboard.' ?></span>
      </form>
<?php endif; ?>
<?php endif; ?>
    </div>
  </div>
</div>
<script>
  // a column's dropdown: its options are the page's own links
  for (const pick of document.querySelectorAll('select[data-go]')) pick.addEventListener('change', () => { location.href = pick.value; });
</script>
