<?php
// Different from plan · record (the user, 2026-12-15; admins only): every machine that was different from the plan, recorded by the
// every-minute job (migration 046). The records card with the Status tabs and the Line / Machine filters; on its right side, four number cards (Total, Open, Fixed,
// Most on; the user, 2026-12-16; ?range= still works, 7 days by default) above the picked record.
// Requires: $f (filters), $summary (null = migration 046 not run), $counts (tabs, ignore Status), $rows, $pageNo, $machines.
$query = array_filter($f, fn (string $v) => $v !== '');
$total = $summary['total'] ?? 0;
$pages = max(1, (int) ceil($total / MismatchRecord::PAGE));
$first = ($pageNo - 1) * MismatchRecord::PAGE;
$to = fn (array $over) => url('dashboard/record?' . http_build_query(array_filter(array_merge($f, $over), fn (string $v) => $v !== '')));
$link = fn (int $n) => $to(['p' => (string) $n]);
$pick = function (string $name, string $label, string $all, array $options) use ($f): void {
    echo '<select class="input rec-pick' . ($f[$name] !== '' ? ' is-set' : '') . '" name="' . $name . '" aria-label="' . $label . '"><option value="">' . $all . '</option>';
    foreach ($options as $value => $text) {
        echo '<option value="' . e((string) $value) . '"' . ((string) $value === $f[$name] ? ' selected' : '') . '>' . e((string) $text) . '</option>';
    }
    echo '</select>';
};
$tabs = ['' => ['All', $counts['total'] ?? 0], 'open' => ['Open', $counts['open'] ?? 0], 'fixed' => ['Fixed', $counts['fixed'] ?? 0]];
$topLine = $counts && $counts['lines'] ? array_key_first($counts['lines']) : null;
?>
<div class="teams-page">
<?php $railActive = 'record'; require __DIR__ . '/../partials/' . (Auth::inArea('planner') ? 'plan' : 'stock') . '-rail.php'; ?>
<div class="teams-main">
<?php
[$alertType, $alertMessage] = $summary === null ? ['warning', 'Run database/migrations/046_mismatch_log.sql in phpMyAdmin first. Nothing is recorded until then.'] : ['', ''];
require __DIR__ . '/../components/alert.php';
if (($flash ?? null) !== null) {
    [$alertType, $alertMessage] = $flash === '' ? ['success', 'Email sent.'] : ['warning', 'Not sent: ' . $flash];
    require __DIR__ . '/../components/alert.php';
}
$mailer = Auth::may('email') && MismatchRecord::ready(); // Admin of Admin and the super admin send (2026-12-16)
?>
<?php if ($summary): ?>
  <div class="card rec-table">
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
      <a class="btn btn-sm btn-outline" aria-label="Download Excel (.xlsx)" href="<?= e(url('dashboard/record/excel?' . http_build_query($query))) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M8 11l4 4 4-4"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>.xlsx</a>
    </div>

    <?php // Inbox (the user picked B, 2026-12-16): the list on the left, the picked one's whole story on the right ?>
    <div class="rec-inbox">
      <div class="rec-list">
<?php
$now = time();
$view = [];
foreach ($rows as $r) {
    $verified = ($r['verified_at'] ?? null) !== null;
    $mailed = ($r['mailed_at'] ?? null) !== null;
    $auto = strtotime($r['first_seen']) + MismatchRecord::HOLD_MINUTES * 60;
    // red = still Open, green = Fixed; then what is left to do (2026-12-16)
    $todo = $mailed ? 'Sent' : ($verified ? 'Send' : ($r['fixed_at'] === null ? 'No cause' : ''));
    $tone = $r['fixed_at'] === null ? 'bad' : 'ok';
    $badge = implode(' · ', array_filter([$r['fixed_at'] === null ? 'Open' : 'Fixed', $todo]));
    $view[] = $r + ['verified' => $verified, 'mailed' => $mailed, 'auto' => $auto, 'tone' => $tone, 'badge' => $badge];
}
$picked = $view[0]['id'] ?? 0;
foreach ($view as $r) { // open on the one that waits for a Send
    if ($r['verified'] && !$r['mailed']) { $picked = $r['id']; break; }
}
// Add cause: the same rows the pop-up asks about (this shift and the one before)
$askable = MismatchRecord::canVerify() ? array_map('intval', array_column(MismatchRecord::waiting(), 'id')) : [];
$hm = fn (string|int $t) => date('H:i', is_int($t) ? $t : strtotime($t));
?>
<?php foreach ($view as $r): ?>
        <button type="button" class="rec-item" data-id="<?= (int) $r['id'] ?>" aria-pressed="<?= $r['id'] === $picked ? 'true' : 'false' ?>">
          <span><b><?= e($r['machine']) ?></b><span class="rec-badge <?= $r['tone'] ?>"><?= $r['badge'] ?></span></span>
          <span class="text-xs text-muted"><?= e($r['verified'] ? MismatchRecord::causeText($r) : MismatchRecord::whyLabel($r['why'])) ?></span>
          <span class="text-xs text-muted"><?= e(date('M j', strtotime($r['shift_date']))) ?> · <?= $r['shift'] === Shift::NIGHT ? 'Night' : 'Day' ?> · <?= $hm($r['first_seen']) ?></span>
        </button>
<?php endforeach; ?>
      </div>
      <div class="rec-main">
<?php
$period = strtolower(MismatchRecord::RANGES[$f['range']]);
$open = (int) ($counts['open'] ?? 0);
$most = $topLine !== null ? (int) $counts['lines'][$topLine] : 0;
// [tone, value, label]: text only, no icons (the user, 2026-12-16)
$cards = [
    ['info', (int) ($counts['total'] ?? 0), 'Total, ' . $period],
    [$open ? 'bad' : '', $open, 'Open now'],
    ['ok', (int) ($counts['fixed'] ?? 0), 'Fixed'],
    ['warn', $topLine ?? '—', $most ? 'Most, ' . $most . ($most === 1 ? ' time' : ' times') : 'Most on'],
];
?>
  <section class="rec-cards" aria-label="Different from plan, <?= e($period) ?>">
<?php foreach ($cards as [$tone, $value, $label]): ?>
    <div class="card <?= $tone ?>"><b><?= e((string) $value) ?></b><span class="text-xs text-muted"><?= e($label) ?></span></div>
<?php endforeach; ?>
  </section>
<?php foreach ($view as $r): ?>
      <article class="rec-detail" data-id="<?= (int) $r['id'] ?>"<?= $r['id'] === $picked ? '' : ' hidden' ?>>
        <header>
          <div>
            <h2><?= e($r['machine']) ?> · <?= e($r['line']) ?></h2>
            <p class="text-sm text-muted"><?= e(implode(' · ', array_filter([(string) $r['part_code'], (string) $r['part_name'], $r['mh'] ? 'MH ' . $r['mh'] : '']))) ?></p>
          </div>
<?php if (in_array((int) $r['id'], $askable, true)): ?>
          <button class="btn" type="button" data-cause="<?= (int) $r['id'] ?>">Add cause</button>
<?php endif; ?>
<?php if ($mailer && $r['verified'] && !$r['mailed']): ?>
          <form method="post" action="<?= e(url('dashboard/record/send')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn" type="submit">Send email</button></form>
<?php endif; ?>
        </header>
        <div class="rec-vs">
          <div><span class="text-xs text-muted">Plan material</span><b><?= e((string) ($r['plan_material'] ?? '—')) ?></b></div>
          <div class="is-bad"><span class="text-xs text-muted">Loaded material</span><b><?= e((string) ($r['loaded_material'] ?? '—')) ?></b></div>
        </div>
<?php // what happened, in time order; what is still to come last (2026-12-16)
$done = [[$r['first_seen'], 'is-bad', MismatchRecord::whyLabel($r['why'])]];
if ($r['verified']) { $done[] = [$r['verified_at'], 'is-done', $r['verified_by'] . ': ' . MismatchRecord::causeText($r)]; }
if ($r['fixed_at'] !== null) { $done[] = [$r['fixed_at'], 'is-done', MismatchRecord::statusLabel($r) . (trim((string) $r['fixed_by']) !== '' ? ' by ' . $r['fixed_by'] : '')]; }
if ($r['mailed']) { $done[] = [$r['mailed_at'], 'is-done', 'Emailed by ' . ($r['mailed_by'] ?? 'Auto')]; }
usort($done, fn (array $x, array $y) => strcmp((string) $x[0], (string) $y[0]));
?>
        <ol class="rec-steps">
<?php foreach ($done as [$at, $class, $text]): ?>
          <li class="<?= $class ?>"><b><?= $hm($at) ?></b> <?= e($text) ?></li>
<?php endforeach; ?>
<?php if (!$r['verified']): ?>
          <li class="is-next">No cause yet</li>
<?php endif; ?>
<?php if (!$r['mailed'] && ($r['verified'] || $r['fixed_at'] === null) && $r['auto'] > $now): ?>
          <li class="is-next"><b><?= $hm($r['auto']) ?></b> Email goes out by itself</li>
<?php endif; ?>
        </ol>
      </article>
<?php endforeach; ?>
<?php if (!$rows): ?>
      <div class="rec-none"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg><b><?= $f['line'] !== '' || $f['status'] !== '' || $f['q'] !== '' ? 'Nothing for these filters' : 'Nothing different from the plan' ?></b><span class="text-sm text-muted">In the picked period.</span></div>
<?php endif; ?>
      </div>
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
  // Record inbox: a click shows that one's story
  document.querySelector('.rec-list')?.addEventListener('click', (e) => {
    const item = e.target.closest('.rec-item');
    if (!item) return;
    for (const i of e.currentTarget.children) i.setAttribute('aria-pressed', String(i === item));
    for (const d of document.querySelectorAll('.rec-detail')) d.hidden = d.dataset.id !== item.dataset.id;
    // on a phone the story is under the list: bring it up
    if (matchMedia('(max-width: 639px)').matches) document.querySelector('.rec-detail:not([hidden])')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
</script>
