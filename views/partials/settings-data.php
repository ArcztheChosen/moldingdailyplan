<?php
// Settings -> Data (layout A): the tables on the left, the picked one on the right. $d = DataBrowser::view, $menu, $edit
// (the row being changed: its key, 'new' = a new machine or material, null = none), $dataError. Uses $pager of settings.php.
$pageNo = $d['pageNo']; // $pager reads it
$state = ['q' => $d['q'], 'sort' => $d['sort'], 'dir' => $d['sort'] === null ? null : $d['dir'], 'f' => $d['filters'], 'page' => $d['pageNo']];
$link = function (array $change = []) use ($d, $state): string {
    $query = array_filter(array_merge(['tab' => 'data', 't' => $d['key']], $state, $change), fn ($v) => $v !== null && $v !== '' && $v !== []);

    return url('settings?' . http_build_query($query));
};
$canEdit = $d['error'] === null && $d['editable'] !== [];
$canAdd = $canEdit && in_array($d['key'], ['machines', 'materials'], true);
// what a new row starts with: a material gets the next No. and 0 kg (the user may type another No., the one on the sack QR)
$fresh = $d['key'] === 'materials' ? ['id' => (string) DataBrowser::nextMaterialId(), 'virgin_kg' => '0', 'recycled_kg' => '0', 'mixed_kg' => '0'] : ['is_active' => '1'];
$editing = false; // true once the row of $edit is on this page
$show = function (string $col, $value) use ($d): string {
    $text = $d['lookups'][$col][$value ?? ''] ?? $value;

    return (string) $text === '' ? '—' : (string) $text;
};
// the cells of the row being added or changed; their inputs belong to the form under the table
$inputs = function (?array $row) use ($d, $show, $fresh): void {
    foreach ($d['columns'] as $col => [$heading]) {
        echo '<td data-label="' . e($heading) . '">';
        if ($row !== null && !in_array($col, $d['editable'], true)) {
            echo e($show($col, $row[$col]));
        } else {
            $now = $row === null ? ($fresh[$col] ?? '') : (string) $row[$col];
            $name = 'form="data_row" name="v[' . e($col) . ']" aria-label="' . e($heading) . '"';
            if (isset($d['choices'][$col])) {
                echo '<select class="input" ' . $name . '>';
                $options = $d['choices'][$col];
                if ($row !== null && !isset($options[$now])) {
                    $options = [$now => $now === '' ? '—' : $now] + $options; // what the row has stays until another is picked
                }
                foreach ($options as $value => $label) {
                    echo '<option value="' . e((string) $value) . '"' . ((string) $value === $now ? ' selected' : '') . '>' . e((string) $label) . '</option>';
                }
                echo '</select>';
            } elseif (str_contains($now, "\n") || mb_strlen($now) > 60) {
                echo '<textarea class="input" rows="3" ' . $name . ">\n" . e($now) . '</textarea>';
            } else {
                echo '<input class="input" ' . $name . ' value="' . e($now) . '"' . ($row === null ? ' required' : '') . '>';
            }
            if ($row !== null) {
                echo '<input type="hidden" form="data_row" name="was[' . e($col) . ']" value="' . e($now) . '">';
            }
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
<?php if ($canAdd): ?>
        <a class="btn btn-outline btn-sm" href="<?= e($link(['edit' => 'new'])) ?>">Add</a>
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
<?php if ($canAdd && $edit === 'new'): ?>
          <tr class="data-editing"><?php $inputs(null); ?><td></td></tr>
<?php endif; ?>
<?php foreach ($d['rows'] as $row): ?>
<?php $id = $canEdit ? DataBrowser::rowId($row, $d['keys']) : null; ?>
<?php if ($canEdit && $edit === $id): ?>
<?php $editing = true; ?>
          <tr class="data-editing"><?php $inputs($row); ?><td></td></tr>
<?php else: ?>
          <tr>
<?php foreach ($d['columns'] as $col => [$heading]): ?>
            <td data-label="<?= e($heading) ?>"><?= e($show($col, $row[$col])) ?></td>
<?php endforeach; ?>
<?php if ($canEdit): ?>
            <td><a href="<?= e($link(['edit' => $id])) ?>" aria-label="Edit <?= e($show(array_key_first($d['columns']), $row[array_key_first($d['columns'])])) ?>">Edit</a></td>
<?php endif; ?>
          </tr>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($d['rows'] === [] && $edit !== 'new'): ?>
          <tr><td colspan="<?= count($d['columns']) + ($canEdit ? 1 : 0) ?>" class="text-muted">Nothing found.</td></tr>
<?php endif; ?>
        </tbody>
      </table>
      </div>
<?php if (($canAdd && $edit === 'new') || $editing): ?>
      <form class="data-save" id="data_row" method="post" action="<?= e(url('settings/data/save')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="t" value="<?= e($d['key']) ?>">
        <input type="hidden" name="row" value="<?= e((string) $edit) ?>">
        <input type="hidden" name="back" value="<?= e(http_build_query($state)) ?>">
        <button class="btn btn-sm" type="submit">Save</button>
        <a class="btn btn-ghost btn-sm" href="<?= e($link()) ?>">Cancel</a>
        <span class="text-xs text-muted"><?= $edit === 'new' ? ($d['key'] === 'materials' ? 'The No. is the number on the sack QR. The Plan and the Masterlist show the new material at once.' : 'Check the code well: it cannot be changed after saving.') : ($d['group'] === 'view' ? 'A record the system or another system wrote: your change goes straight to the database, with no history.' : 'Goes straight to the database.') ?></span>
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
