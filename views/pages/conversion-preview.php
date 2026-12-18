<?php
// Conversion -> Preview (option A, the user 2026-12-18): the MONITORING sheet drawn like the Excel, view only, with the Excel's
// column notes beside it as yellow notes (the Excel's two, or the ones made with the Note button) (no LEGEND, no TIMING OF SENDING). Zoom and drag: modules/sheet-zoom.js.
// Requires: $shift, $group, $lastDate, $rows, $error.
$statuses = require __DIR__ . '/../../app/Config/machine_statuses.php';
$day = date('j-M', strtotime($shift['date'])); // 16-Dec, as in the Excel
$hm = fn (?string $t) => $t === null ? '' : ltrim(substr($t, 0, 2), '0') . substr($t, 2, 3); // 07:30 -> 7:30, the Excel's h:mm
$notes = ConversionMonitor::notes();
$query = http_build_query(['date' => $shift['date'], 'shift' => $shift['key'], 'line' => $group]);
?>
<div class="teams-page">
<?php $railActive = 'conversion'; require __DIR__ . '/../partials/plan-rail.php'; ?>
<div class="teams-main preview-panel">
<div class="page-header output-head conv-head"><?php // the same calm header as the table page (option C, the user 2026-12-18) ?>
  <div>
    <h1 class="page-title">Conversion Preview</h1>
    <p class="text-sm text-muted"><?= e($shift['title']) ?> · Line <?= e($group) ?> · what the Excel looks like</p>
  </div>
  <div class="output-actions">
    <form class="conv-pick" method="get" action="<?= e(url('conversion/preview')) ?>" id="preview_shift">
      <input type="date" name="date" value="<?= e($shift['date']) ?>" max="<?= e($lastDate) ?>" aria-label="Date" required>
      <span class="conv-pick-sep" aria-hidden="true"></span>
      <select name="shift" aria-label="Shift"><option value="day"<?= $shift['key'] === 'day' ? ' selected' : '' ?>>Day shift</option><option value="night"<?= $shift['key'] === 'night' ? ' selected' : '' ?>>Night shift</option></select>
      <input type="hidden" name="line" value="<?= e($group) ?>">
      <noscript><button class="btn btn-outline btn-sm" type="submit">Show</button></noscript>
    </form>
    <a class="btn btn-sm output-expand output-excel" aria-label="Download Excel (.xlsx)" href="<?= e(url('conversion/excel?' . $query)) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" width="16" height="16"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14"/></svg>
      Excel
    </a>
  </div>
</div>
<div class="output-toolbar conv-toolbar conv-preview-bar"><?php // the Line tabs, Note and Table: the same row as the table page ?>
  <nav class="pill stock-tabs" aria-label="Lines">
<?php foreach (array_keys(ConversionMonitor::GROUPS) as $g): ?>
    <a href="<?= e(url('conversion/preview?' . http_build_query(['date' => $shift['date'], 'shift' => $shift['key'], 'line' => $g]))) ?>"<?= $g === $group ? ' aria-current="true"' : '' ?>>Line <?= e($g) ?></a>
<?php endforeach; ?>
  </nav>
  <div class="conv-links">
    <span class="text-xs text-muted" id="zoom_value" aria-live="polite" title="Wheel or + / − to zoom, 0 to fit, drag to move"></span>
<?php $noteLink = true; require __DIR__ . '/../partials/conversion-note.php'; ?>
    <a class="conv-link" href="<?= e(url('conversion?' . $query)) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 5h18v14H3zM3 10h18M9 5v14"/></svg>Table</a>
  </div>
</div>

<?php if ($error): ?>
<?php [$alertType, $alertMessage] = ['error', $error]; require __DIR__ . '/../components/alert.php'; ?>
<?php else: ?>
<div class="sheet-view" id="sheet_view" tabindex="0" aria-label="Conversion sheet preview, scroll or drag to see all of it">
  <div class="sheet-scale" id="sheet_scale">
    <div class="xl-sheet cv-sheet">
      <div class="cv-title">CONVERSION MONITORING</div>
      <div class="cv-body">
        <table class="cv-grid">
          <thead>
            <tr><th colspan="8" class="cv-blank"></th><th colspan="3" class="cv-yy">Start-Up</th><th colspan="2" class="cv-yy">SAMPLE SUBMISSION (TIME)</th><th colspan="2" class="cv-blank"></th></tr>
            <tr>
<?php foreach (['date' => ['y', 8], 'line' => ['y', 5], 'mc' => ['y', 9], 'part_code' => ['y', 18], 'part_name' => ['k', 40], 'line_in_charge' => ['g', 14], 'maintenance' => ['g', 14], 'line_leader' => ['b', 14], 'startup_plan' => ['y', 10], 'startup_leader' => ['b', 10], 'startup_actual' => ['b', 10], 'sample_plan' => ['b', 10], 'sample_actual' => ['g', 10], 'total' => ['k', 11], 'remarks' => ['r', 32]] as $key => [$c, $w]): ?>
              <th class="cv-<?= $c ?><?= isset($notes[$key]) ? ' cv-noted' : '' ?>" style="width:<?= $w ?>ch"><?= e(ConversionMonitor::COLUMNS[$key]) ?></th>
<?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
<?php foreach ($rows as $r): $color = $statuses[$r['status'] ?? '']['color'] ?? '#FFFFFF'; ?>
            <tr>
              <td class="cv-b"><?= e($day) ?></td><td class="cv-b"><?= (int) $r['line_id'] ?></td><td><?= e((string) $r['machine_code']) ?></td>
              <td class="cv-b"<?= $r['id'] !== null && $color !== '#FFFFFF' ? ' style="background:' . e($color) . '"' : '' ?>><?= $r['id'] === null ? '' : e($r['part_code'] . (($r['mold'] ?? '') !== '' ? ' #' . $r['mold'] : '')) ?></td>
              <td><?= e((string) $r['part_name']) ?></td>
              <td><?= e((string) $r['line_in_charge']) ?></td><td><?= e((string) $r['maintenance']) ?></td><td><?= e((string) $r['line_leader']) ?></td>
              <td class="cv-b"><?= e($hm($r['startup_plan'])) ?></td><td><?= e($hm($r['startup_leader'])) ?></td><td><?= e($hm($r['startup_actual'])) ?></td><td><?= e($hm($r['sample_plan'])) ?></td><td><?= e($hm($r['sample_actual'])) ?></td>
              <td<?= $r['over'] ? ' class="cv-red"' : '' ?>><?= $r['total'] ?? '' ?></td>
              <td class="cv-left"><?= e((string) $r['remarks']) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
        <div class="cv-notes">
<?php foreach ($notes as $key => $text): ?>
          <div class="cv-note"><b><?= e(ConversionMonitor::columnName($key)) ?></b><?= nl2br(e($text)) ?></div>
<?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
</div>
</div>
