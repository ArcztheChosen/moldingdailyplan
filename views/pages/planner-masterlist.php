<?php // Plan -> Masterlist (option A, the user 2026-12-01): every part + mold of the planner's masterlist in one table, a search, and an edit panel at the side. ?>
<?php
[$error, $typed, $note, $done] = ($flash ?? []) + [null, null, null, null]; // $note: saved but a Mats number is missing (2026-12-01); $done: "Deleted …" (2026-12-03)
$known = array_flip($machines);
$num = fn ($v) => $v === null ? '' : rtrim(rtrim((string) $v, '0'), '.'); // 9.7180 -> 9.718
$noMachine = count(array_filter($rows, fn (array $r) => $r['machines'] === ''));
$gaps = count(array_filter($rows, fn (array $r) => $r['cavity'] === null || $r['pw'] === null || $r['rw'] === null)); // red: Mats cannot be computed (the user 2026-12-01: "red mo ang mga kulang")
?>
<div class="teams-page">
<?php $railActive = 'masterlist'; require __DIR__ . '/../partials/plan-rail.php'; ?>
<div class="teams-main ml-apple"><?php // Apple look, Teams rows (the user 2026-12-17): mold icon, name over code in one Part cell ?>
<div class="page-header">
  <div>
    <h1 class="page-title">Masterlist</h1>
    <p class="text-sm text-muted">Every part + mold the Plan can run. Cavity, PW and RW give the Plan's Mats; the machines say where a part may run.<?= $gaps || $noMachine ? ' <span class="ml-todo">' . implode(' · ', array_filter([$gaps ? $gaps . ' to complete' : '', $noMachine ? $noMachine . ' with no machine' : ''])) . '</span>' : ' <span class="ml-done">Everything is complete.</span>' ?></p>
  </div>
</div>
<div class="ml-cards" role="group" aria-label="Show in the table"><?php // design A: the cards filter the table (the user 2026-12-15)
foreach ([
    'all'       => ['All parts', count($rows), 'part + mold', false, 'Every part + mold'],
    'missing'   => ['Missing', $gaps, 'Cavity / PW / RW', true, "Cavity, PW and RW give the Plan's Mats"],
    'nomachine' => ['No machine', $noMachine, 'no machine set', true, 'Parts with no machine'],
    'noct'      => ['No Tonnage / CT', count(array_filter($rows, fn (array $r) => ($r['tonnage'] ?? null) === null || ($r['cycle_time'] ?? null) === null)), count(array_filter($rows, fn (array $r) => ($r['tonnage'] ?? null) === null)) . ' no tonnage · ' . count(array_filter($rows, fn (array $r) => ($r['cycle_time'] ?? null) === null)) . ' no CT', true, 'Parts with no Tonnage or no cycle time'], // the user 2026-12-17
    'new'       => ['New', count($requests ?: []), 'waiting for approval', false, 'New parts waiting for approval'],
] as $key => [$label, $n, $hint, $bad, $tip]): ?>
  <button class="ml-card<?= $bad ? ($n ? ' is-bad' : ' is-ok') : '' ?>" type="button" data-card="<?= $key ?>" title="<?= e($tip) ?>" aria-pressed="<?= $key === 'all' ? 'true' : 'false' ?>"<?= $n ? '' : ' disabled' ?>><span><?= e($label) ?></span><b><?= (int) $n ?></b><span><?= e($hint) ?></span></button>
<?php endforeach; ?>
</div>

<?php
[$alertType, $alertMessage] = match (true) {
    $typed !== null => [$error ? 'error' : ($note ? 'warning' : 'success'), $error ?? $note ?? $done ?? 'Saved.'],
    !$rows          => ['warning', 'The masterlist is empty. Run database/migrations/027_planner_masterlist.sql in phpMyAdmin first.'],
    default         => ['', ''],
};
require __DIR__ . '/../components/alert.php';
?>

<div class="ml-body">
  <div class="ml-left"><?php // the search sits above the table, at its right (the user, 2026-12-09: "sa taas neto" = over the Machines column) ?>
  <div class="ml-tools">
    <input class="input ml-search" type="search" id="ml_search" value="<?= e((string) ($_GET['q'] ?? '')) ?>" placeholder="Search part, name, material or machine" aria-label="Search the masterlist">
    <button class="btn btn-sm btn-outline" type="button" id="ml_new" title="Start a new part + mold in the panel">+ New part</button><?php // the user 2026-12-15 (design A): a clear way to add; before, only the search or typing in the empty panel ?>
  </div>
  <div class="card ml-list">
    <table class="history-table ml-table">
      <thead><tr><th>Part</th><th>Material</th><th data-sort="cavity"><button class="th-sort" type="button">Cav.</button></th><th data-sort="pw" title="Part Weight, grams per piece"><button class="th-sort" type="button">PW (g)</button></th><th data-sort="rw" title="Runner Weight, grams per shot"><button class="th-sort" type="button">RW (g)</button></th><th data-sort="tonnage" title="Machine size the part needs, tons"><button class="th-sort" type="button">Tonnage</button></th><th data-sort="cycle_time" title="Machine cycle time, seconds per shot"><button class="th-sort" type="button">CT (s)</button></th><th>Machines</th></tr></thead>
<?php if ($requests): // new parts waiting for the super admin or a sub admin (2026-12-04): shown grayed, not editable, outside #ml_rows (the search and the edit panel skip them) ?>
      <tbody class="ml-requests">
<?php foreach ($requests as $q): $d = (array) json_decode((string) $q['data'], true); ?>
        <tr class="is-request" title="Requested by <?= e((string) $q['requested_name']) ?> · <?= e(date('M j, H:i', strtotime((string) $q['requested_at']))) ?>">
          <td data-label="Part"><span class="ml-mold">#<?= (int) $q['mold'] ?></span><span class="ml-part"><?= e((string) $q['part_name']) ?> <span class="ml-chip is-waiting">Waiting for approval</span><small><?= e($q['part_code']) ?><?= $q['extra'] !== '' ? ' ' . e($q['extra']) : '' ?></small></span></td>
          <td data-label="Material"><?= e((string) ($d['material'] ?? '—')) ?></td>
          <td data-label="Cav."><?= e((string) (($d['cavity'] ?? '') ?: '—')) ?></td>
          <td data-label="PW"><?= e((string) (($d['pw'] ?? '') ?: '—')) ?></td>
          <td data-label="RW"><?= e((string) (($d['rw'] ?? '') ?: '—')) ?></td>
          <td data-label="Tonnage"><?= e((string) (($d['tonnage'] ?? '') ?: '—')) ?></td>
          <td data-label="CT (s)"><?= e((string) (($d['cycle_time'] ?? '') ?: '—')) ?></td>
          <td data-label="Machines"><?= e((string) (($d['machines'] ?? '') ?: 'none')) ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
<?php endif; ?>
      <tbody id="ml_rows">
<?php foreach ($rows as $r): $list = $r['machines'] === '' ? [] : explode(', ', $r['machines']); $gap = $r['cavity'] === null || $r['pw'] === null || $r['rw'] === null; ?>
        <tr tabindex="0"<?= $gap ? " class=\"is-gap\" data-gap" : "" ?> data-row="<?= e(json_encode(['id' => (int) $r['id'], 'part_code' => $r['part_code'], 'mold' => (string) $r['mold'], 'extra' => $r['extra'], 'part_name' => $r['part_name'], 'material' => (string) $r['material'], 'cavity' => (string) $r['cavity'], 'pw' => $num($r['pw']), 'rw' => $num($r['rw']), 'tonnage' => (string) ($r['tonnage'] ?? ''), 'cycle_time' => $num($r['cycle_time'] ?? null), 'machines' => $r['machines']])) ?>">
          <td data-label="Part"><span class="ml-mold">#<?= (int) $r['mold'] ?></span><span class="ml-part"><?= e($r['part_name']) ?><small><?= e($r['part_code']) ?><?= $r['extra'] !== '' ? ' ' . e($r['extra']) : '' ?></small></span></td>
          <td data-label="Material"<?= $r['material'] === null ? ' class="ml-gap"' : '' ?>><?= $r['material'] === null ? '—' : e($r['material']) ?><?php if (isset($waiting[$r['part_key']])): ?> <span class="ml-chip is-waiting" title="Waiting for IT Admin approval">→ <?= e($waiting[$r['part_key']]) ?>?</span><?php endif; ?></td>
          <td data-label="Cav."<?= $r['cavity'] === null ? ' class="ml-gap"' : '' ?>><?= $r['cavity'] === null ? '—' : (int) $r['cavity'] ?></td>
          <td data-label="PW"<?= $r['pw'] === null ? ' class="ml-gap"' : '' ?>><?= $r['pw'] === null ? '—' : e($num($r['pw'])) ?></td>
          <td data-label="RW"<?= $r['rw'] === null ? ' class="ml-gap"' : '' ?>><?= $r['rw'] === null ? '—' : e($num($r['rw'])) ?></td>
          <td data-label="Tonnage"<?= ($r['tonnage'] ?? null) === null ? ' class="ml-gap"' : '' ?>><?= ($r['tonnage'] ?? null) === null ? '—' : (int) $r['tonnage'] ?></td><?php // red when empty (the user 2026-12-17), like Cav. / PW / RW ?>
          <td data-label="CT (s)"<?= ($r['cycle_time'] ?? null) === null ? ' class="ml-gap"' : '' ?>><?= ($r['cycle_time'] ?? null) === null ? '—' : e($num($r['cycle_time'])) ?></td>
          <td data-label="Machines"<?= $list ? '' : ' class="ml-gap"' ?>><span class="ml-machines"><?php foreach (array_slice($list, 0, 3) as $m): ?><span class="ml-chip<?= isset($known[strtoupper($m)]) ? '' : ' is-unknown' ?>"<?= isset($known[strtoupper($m)]) ? '' : ' title="Not a machine of this system"' ?>><?= e($m) ?></span><?php endforeach; ?><?php if (count($list) > 3): ?><span class="ml-chip is-more" title="<?= e(implode(', ', array_slice($list, 3))) ?>">+<?= count($list) - 3 ?></span><?php endif; ?><?php if (!$list): ?>none<?php endif; ?></span></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
    <nav class="table-pager text-xs text-muted" id="ml_pager" aria-label="Pages"></nav>
    <p class="text-sm text-muted ml-none" id="ml_none" hidden>Nothing matches. <button class="btn btn-sm btn-outline" type="button" id="ml_add">Add it as a new part</button></p><?php // search only, no Add part button (the user 2026-12-01): a new part starts from a search that finds nothing ?>
  </div>
  </div>

  <div class="ml-dim" id="ml_dim"></div><?php // the edit panel is a drawer from the right (the user 2026-12-15, like the shadcn dashboard); the dim closes it ?>
  <form class="card ml-edit" inert method="post" action="<?= e(url('planner/masterlist')) ?>" id="ml_form" data-add-label="<?= $boss ? 'Add to masterlist' : 'Send request' ?>"<?= $typed && $error ? ' data-typed="' . e(json_encode($typed)) . '"' : '' ?>>
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="ml_id">
    <h2 class="ml-edit-title" id="ml_title">Pick a row to edit, or fill in to add a new part</h2><?php // the user 2026-12-04: adding needs no pick ?>
    <div class="ml-grid">
      <label class="ml-field ml-wide"><span class="label">Part Code</span><input class="input" name="part_code" required maxlength="40" autocomplete="off"></label>
      <label class="ml-field"><span class="label">Mold #</span><input class="input" name="mold" inputmode="numeric" maxlength="5" placeholder="0 = none"></label>
      <label class="ml-field ml-two"><span class="label">Elastomer / Shaft</span><input class="input" name="extra" maxlength="20" placeholder="Optional"></label>
      <label class="ml-field ml-wide"><span class="label">Part Name</span><input class="input" name="part_name" maxlength="150"></label>
      <label class="ml-field ml-wide"><span class="label">Material</span><input class="input" name="material" maxlength="150" list="ml_materials" autocomplete="off" placeholder="Type to search the material list"></label><?php // molding_resin.masterlist only (2026-12-04): sets the part's material in part_resins ?>
      <datalist id="ml_materials"><?php foreach (array_keys($materials) as $label): ?><option value="<?= e($label) ?>"></option><?php endforeach; ?></datalist>
      <label class="ml-field"><span class="label">Cavity</span><input class="input" name="cavity" inputmode="numeric"></label>
      <label class="ml-field"><span class="label" title="Part Weight: grams of one piece">PW · g per piece</span><input class="input" name="pw" inputmode="decimal"></label>
      <label class="ml-field"><span class="label" title="Runner Weight: grams of the runner of one shot (shared by every cavity)">RW · g per shot</span><input class="input" name="rw" inputmode="decimal"></label>
      <label class="ml-field"><span class="label" title="Machine size the part needs, tons">Tonnage</span><input class="input" name="tonnage" inputmode="numeric" placeholder="tons" required></label>
      <label class="ml-field ml-two"><span class="label" title="Machine cycle time: seconds of one shot">Cycle time · seconds</span><input class="input" name="cycle_time" inputmode="decimal" placeholder="seconds" required></label>
      <label class="ml-field ml-wide"><span class="label">Machines</span><textarea class="input ml-machines-input" name="machines" rows="3" maxlength="600" placeholder="1NEX6, 2NEX6, 2S5A"></textarea></label>
    </div>
    <p class="text-xs text-muted"><b>Machines:</b> where this part + mold may run, comma separated. Listed = Registered. Not listed = the run is 4M and waits for approval.<br><b>Material:</b> pick it from the list.<?php if (!$boss): ?> New part or new material: Send request, an admin approves it.<?php else: ?> A new part shows on the Plan at once.<?php endif; ?></p><?php // how to register, the user 2026-12-04: "lagyan mo nalang dito para malaman nila" ?>
    <div class="ml-actions"><button class="btn btn-sm" type="submit" id="ml_save" disabled>Save</button><button class="btn btn-sm btn-outline" type="button" id="ml_cancel">Cancel</button></div>
  </form>
</div>

<dialog class="ml-confirm" id="ml_delete" aria-labelledby="ml_delete_title" aria-describedby="ml_delete_text"><?php // slide a row left, Delete, then this (option A, the user 2026-12-03) ?>
  <form method="post" action="<?= e(url('planner/masterlist/delete')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="ml_delete_id">
    <h2 class="ml-confirm-title" id="ml_delete_title">Delete this row?</h2>
    <p class="text-sm text-muted" id="ml_delete_text"></p>
    <div class="ml-confirm-actions"><button class="btn btn-sm btn-outline" type="button" id="ml_delete_cancel">Cancel</button><button class="btn btn-sm btn-destructive" type="submit">Delete</button></div>
  </form>
</dialog>
</div>
</div>
