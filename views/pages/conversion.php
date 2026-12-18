<?php
// Conversion Monitoring, the Excel's 15 visible columns in a Teams-like table (option B: soft role colors on the headers, the status color as a bar at the row's left; the user 2026-12-18; the .xlsx keeps the Excel look): every machine of one line pair in line + machine order; typed cells save on their own.
// Requires: $shift, $group, $ended, $lastDate, $rows, $error.
$cell = fn (array $r, string $field, string $kind, string $label) => $r['id'] === null ? '' : '<input class="conv-in' . ($kind === 'text' || $kind === 'note' ? ' is-text' : '') . '" data-field="' . $field . '" value="' . e((string) ($r[$field] ?? '')) . '"'
    . ($kind === 'time' ? ' inputmode="numeric" maxlength="5"' : ($kind === 'ct' ? ' inputmode="decimal"' : ' maxlength="' . ($kind === 'note' ? 255 : 100) . '"'))
    . ' aria-label="' . e($label) . '">';
$day = date('j M', strtotime($shift['date'])); // 16 Dec
$auto = fn (array $r, string $field) => !empty($r[$field . '_auto']) ? ' class="conv-auto" title="From the boxes (Production Monitoring); type to change"' : ''; // a name filled from box_scans
$needs = fn (array $r) => $r['priority'] !== null && $ended && $r['startup_actual'] === null && trim((string) $r['remarks']) === ''; // the Excel: "PLEASE PUT REMARKS WHY NOT CONVERTED"
$waiting = count(array_filter($rows, $needs));
$statuses = require __DIR__ . '/../../app/Config/machine_statuses.php'; // the Part Code cell takes the run's Plan status color, like the Excel (the user 2026-12-18)
$notes = ConversionMonitor::notes();
$noted = fn (string $key) => isset($notes[$key]) ? ' data-noted title="' . e($notes[$key]) . '"' : ''; // the column's note: red corner + hover, like Excel
$tint = fn (array $r) => ($c = $statuses[$r['status'] ?? '']['color'] ?? null) && $c !== '#FFFFFF' ? ' style="--st:' . e($c) . '"' : '';
?>
<div class="teams-page">
<?php $railActive = 'conversion'; require __DIR__ . '/../partials/plan-rail.php'; ?>
<div class="teams-main" id="conv" data-save-url="<?= e(url('conversion/save')) ?>" data-token="<?= e(Auth::csrfToken()) ?>" data-ended="<?= $ended ? '1' : '' ?>">
  <div class="page-header output-head conv-head">
    <div>
      <h1 class="page-title">Conversion Monitoring</h1>
      <p class="text-sm text-muted"><?= e($shift['title']) ?> · Line <?= e($group) ?><?= $waiting ? ' · <span class="ml-todo">' . $waiting . ' not converted, no remarks</span>' : '' ?></p>
    </div>
    <div class="output-actions">
      <form method="get" action="<?= e(url('conversion')) ?>" class="conv-pick"><?php // date + shift as one pill (option C, the user 2026-12-18) ?>
        <input type="hidden" name="line" value="<?= e($group) ?>">
        <input type="date" name="date" value="<?= e($shift['date']) ?>" max="<?= e($lastDate) ?>" aria-label="Date" onchange="this.form.submit()">
        <span class="conv-pick-sep" aria-hidden="true"></span>
        <select name="shift" aria-label="Shift" onchange="this.form.submit()">
          <option value="day"<?= $shift['key'] === 'day' ? ' selected' : '' ?>>Day shift</option>
          <option value="night"<?= $shift['key'] === 'night' ? ' selected' : '' ?>>Night shift</option>
        </select>
      </form>
      <a class="btn btn-sm output-expand output-excel" aria-label="Download Excel (.xlsx)" href="<?= e(url('conversion/excel?' . http_build_query(['date' => $shift['date'], 'shift' => $shift['key'], 'line' => $group]))) ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" width="16" height="16"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14"/></svg>
        Excel
      </a>
    </div>
  </div>

<?php [$alertType, $alertMessage] = $error ? ['error', $error] : ['', '']; require __DIR__ . '/../components/alert.php'; ?>

  <div class="output-toolbar conv-toolbar">
    <nav class="pill stock-tabs" aria-label="Lines">
<?php foreach (array_keys(ConversionMonitor::GROUPS) as $g): ?>
      <a href="<?= e(url('conversion?' . http_build_query(['date' => $shift['date'], 'shift' => $shift['key'], 'line' => $g]))) ?>"<?= $g === $group ? ' aria-current="true"' : '' ?>>Line <?= e($g) ?></a>
<?php endforeach; ?>
    </nav>
    <div class="conv-links"><?php // Note and Preview as quiet links at the end of the tab row (option C, the user 2026-12-18) ?>
<?php $noteLink = true; require __DIR__ . '/../partials/conversion-note.php'; ?>
      <a class="conv-link" href="<?= e(url('conversion/preview?' . http_build_query(['date' => $shift['date'], 'shift' => $shift['key'], 'line' => $group]))) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>Preview</a>
    </div>
  </div>

<?php if (!$error): // the table shows even with no run (the user 2026-12-18) ?>
  <div class="card history table-card conv-card">
    <table class="conv-table">
      <thead>
        <tr><th<?= $noted('date') ?> rowspan="2" class="conv-c-plan">Date</th><th<?= $noted('line') ?> rowspan="2" class="conv-c-plan">Line</th><th<?= $noted('mc') ?> rowspan="2" class="conv-c-plan">MC No.</th><th<?= $noted('part_code') ?> rowspan="2" class="conv-c-plan">Part Code</th><th<?= $noted('part_name') ?> rowspan="2" class="conv-c-pink conv-name">Part Name</th><th<?= $noted('line_in_charge') ?> rowspan="2" class="conv-c-tech">Line In Charge</th><th<?= $noted('maintenance') ?> rowspan="2" class="conv-c-tech">Maintenance</th><th<?= $noted('line_leader') ?> rowspan="2" class="conv-c-prod">Line Leader</th>
          <th colspan="3" class="conv-group">Start-Up</th><th colspan="2" class="conv-group">Sample submission</th>
          <th<?= $noted('total') ?> rowspan="2" class="conv-c-pink">Total (min)</th><th<?= $noted('remarks') ?> rowspan="2" class="conv-c-remarks conv-remarks">Remarks</th></tr>
        <tr><th<?= $noted('startup_plan') ?> class="conv-c-plan">Plan · Planner</th><th<?= $noted('startup_leader') ?> class="conv-c-prod">Plan · Leader</th><th<?= $noted('startup_actual') ?> class="conv-c-prod">Actual · Leader</th><th<?= $noted('sample_plan') ?> class="conv-c-prod">Plan · Leader</th><th<?= $noted('sample_actual') ?> class="conv-c-tech">Actual · Technical</th></tr>
      </thead>
      <tbody>
<?php foreach ($rows as $r): $run = $r['id'] !== null; ?>
        <tr<?= $run ? ' data-id="' . (int) $r['id'] . '"' : ' class="is-empty"' ?><?= $tint($r) ?>>
          <td class="text-muted"><?= e($day) ?></td>
          <td><?= (int) $r['line_id'] ?></td>
          <td class="b"><?= e((string) $r['machine_code']) ?></td>
<?php if (!$run): ?>
          <td colspan="12" class="conv-noplan">No plan this shift</td>
<?php else: ?>
          <td class="conv-pc"><?= e((string) $r['part_code']) ?><?= ($r['mold'] ?? '') !== '' ? ' #' . e((string) $r['mold']) : '' ?></td>
          <td class="conv-name"><?= e((string) $r['part_name']) ?></td>
          <td<?= $auto($r, 'line_in_charge') ?>><?= $cell($r, 'line_in_charge', 'text', 'Line In Charge') ?></td>
          <td><?= $cell($r, 'maintenance', 'text', 'Person In Charge (Maintenance)') ?></td>
          <td<?= $auto($r, 'line_leader') ?>><?= $cell($r, 'line_leader', 'text', 'Line Leader') ?></td>
          <td class="b"><?= $cell($r, 'startup_plan', 'time', 'Start-up plan (Planner)') ?></td>
          <td><?= $cell($r, 'startup_leader', 'time', 'Start-up plan (Line leader)') ?></td>
          <td><?= $cell($r, 'startup_actual', 'time', 'Start-up actual (Line leader)') ?></td>
          <td><?= $cell($r, 'sample_plan', 'time', 'Sample plan (Line leader)') ?></td>
          <td><?= $cell($r, 'sample_actual', 'time', 'Sample actual (Technical)') ?></td>
          <td data-out="total"<?= $r['over'] ? ' data-over' : '' ?><?= $run && $r['standard'] !== null ? ' title="Standard ' . (int) $r['standard'] . ' min · ' . (int) $r['tonnage'] . ' t"' : ($run ? ' title="No Tonnage in the Masterlist, so no Standard"' : '') ?>><?= $r['total'] ?? '' ?></td>
          <td class="conv-remarks<?= $needs($r) ? ' is-needed' : '' ?>"<?= $needs($r) ? ' title="Priority ' . (int) $r['priority'] . ': the shift ended with no start-up"' : '' ?>><?= $cell($r, 'remarks', 'note', 'Remarks') ?></td>
<?php endif; ?>
        </tr>
<?php endforeach; ?>
<?php if (!$rows): ?>
        <tr><td colspan="15" class="conv-none">No machine on Line <?= e($group) ?>.</td></tr>
<?php endif; ?>
      </tbody>
    </table>
  </div>
  <p class="text-xs conv-msg" id="conv_msg" role="status"></p>
  <p class="text-xs text-muted conv-help">Click a cell and type; it saves when you leave it. Times are 24 hours (07:30, or 0730). Part Code = the run's Plan status color; the header color = who types it. Red Total = longer than the Standard for the tonnage (hover it). Red Remarks = a run with a Priority, the shift ended and it has no start-up: write why it was not converted.</p>
<?php endif; ?>
</div>
</div>
