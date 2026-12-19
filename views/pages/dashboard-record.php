<?php
// Different from plan · record (the user, 2026-12-15; admins only): every machine that was different from the plan, recorded by the
// every-minute job (migration 046). A mail-like inbox (design A, the user 2026-12-17): a headline with the open count and an Open / Fixed / All switch, the list by date and
// shift, the picked one on the right. ?range= still works, 7 days by default.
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
$tabs = ['open' => ['Open', $counts['open'] ?? 0], 'fixed' => ['Fixed', $counts['fixed'] ?? 0], 'all' => ['All', $counts['total'] ?? 0]];
$topLine = $perLine ? array_key_first($perLine) : null; // the line with the most, first in the list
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
    <?php $openN = (int) ($counts['open'] ?? 0); // the headline (design C, the user 2026-12-17) ?>
    <div class="rec-head">
      <?php $activeN = (int) ($active['open'] ?? 0); // the Open ones of the shift running now (the user 2026-12-19) ?>
      <div class="rec-stat">
      <b class="rec-big<?= $activeN ? ' is-bad' : ' is-good' ?>"><?= $activeN ?></b>
      <div>
        <h1>active now</h1>
        <p class="text-sm text-muted"><?= e(date('M j', strtotime(Shift::current()['date']))) ?> · <?= Shift::current()['key'] === Shift::NIGHT ? 'Night' : 'Day' ?> shift</p>
      </div>
      </div>
      <span class="rec-vr" aria-hidden="true"></span>
      <div class="rec-stat">
      <b class="rec-big<?= $openN ? ' is-bad' : '' ?>"><?= $openN ?></b>
      <div>
        <h1><a href="<?= e($to(['status' => 'open', 'p' => ''])) ?>">open overall</a></h1><?php // press: only the open ones ?>
        <p class="text-sm text-muted"><?= (int) ($counts['fixed'] ?? 0) ?> fixed of <?= (int) ($counts['total'] ?? 0) ?> · <?= e(strtolower(MismatchRecord::RANGES[$f['range']])) ?></p>
      </div>
      </div>
      <nav class="rec-status" aria-label="Most alerts">
<?php if ($perLine): // the 4 lines with the most alerts (the user 2026-12-17), most first; press: only that line, again: every line ?>
        <div class="rec-lines">
          <span>Most alerts</span>
<?php foreach (array_slice($perLine, 0, 4, true) as $name => $n): $on = $f['line'] === (string) $name; ?>
          <a href="<?= e($to($on ? ['line' => '', 'machine' => '', 'p' => ''] : ['line' => (string) $name, 'machine' => '', 'status' => 'all', 'p' => ''])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><b<?= (string) $name === (string) $topLine ? ' class="is-top"' : '' ?>><?= e((string) $name) ?></b><small><?= (int) $n ?> <?= (int) $n === 1 ? 'time' : 'times' ?></small></a>
<?php endforeach; ?>
        </div>
<?php endif; ?>
      </nav>
    </div>
    <div class="rec-tools">
      <nav class="rec-seg" aria-label="Status">
<?php foreach ($tabs as $status => [$name, $n]): ?>
        <a href="<?= e($to(['status' => (string) $status, 'p' => ''])) ?>"<?= $f['status'] === (string) $status ? ' aria-current="true"' : '' ?>><?= e($name) ?><b<?= $status === 'open' && $n ? ' class="is-bad"' : '' ?>><?= (int) $n ?></b></a>
<?php endforeach; ?>
      </nav>
      <form class="rec-form" method="get" action="<?= e(url('dashboard/record')) ?>">
        <input type="hidden" name="range" value="<?= e($f['range']) ?>"><input type="hidden" name="status" value="<?= e($f['status']) ?>">
        <label class="rec-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input class="input" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search part code..." aria-label="Search part code"></label>
<?php $pick('line', 'Line', 'Line', array_combine(array_keys($machines), array_keys($machines))); ?>
<?php if (isset($machines[$f['line']])) { $pick('machine', 'Machine', 'Machine', array_combine($machines[$f['line']], $machines[$f['line']])); } // Line first, then its machines ?>
        <noscript><button class="btn btn-sm" type="submit">Show</button></noscript>
      </form>
      <a class="btn btn-sm btn-outline" aria-label="Download Excel (.xlsx)" href="<?= e(url('dashboard/record/excel?' . http_build_query($query))) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M8 11l4 4 4-4"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>Excel</a>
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
    // the auto email, as MismatchRecord::due() sends it: after the hold, only when verified or still open, at most 12 hours old
    $waits = !$mailed && ($verified || $r['fixed_at'] === null);
    $pending = $waits && $auto > $now;
    $email = match (true) {
        $mailed => 'Sent ' . date('M j, H:i', strtotime($r['mailed_at'])),
        !$waits => 'Not sent (fixed, no cause)',
        $pending => date('M j, H:i', $auto) . ($verified ? '' : ' if not fixed'),
        $now - strtotime($r['first_seen']) <= 12 * 3600 => 'Due ' . date('H:i', $auto) . ', not sent yet',
        default => 'Not sent (was due ' . date('M j, H:i', $auto) . ')',
    };
    $view[] = $r + ['email' => $email, 'pending' => $pending, 'verified' => $verified, 'mailed' => $mailed, 'auto' => $auto, 'tone' => $tone, 'badge' => $badge];
}
$picked = $view[0]['id'] ?? 0;
foreach ($view as $r) { // open on the one that waits for a Send
    if ($r['verified'] && !$r['mailed']) { $picked = $r['id']; break; }
}
// Add cause: the same rows the pop-up asks about (this shift and the one before)
$askable = MismatchRecord::canVerify() ? array_map('intval', array_column(MismatchRecord::waiting(), 'id')) : [];
$hm = fn (string|int $t) => date('H:i', is_int($t) ? $t : strtotime($t));
?>
<?php // the shift running now always heads the list, even when it has no issue (the user 2026-12-19); not under a filter, not past page 1
$cur = Shift::current();
$hasNow = false;
foreach ($view as $r) { if ($r['shift_date'] === $cur['date'] && $r['shift'] === $cur['key']) { $hasNow = true; } }
if (!$hasNow && $pageNo === 1 && $f['line'] === '' && $f['machine'] === '' && $f['q'] === '' && $f['status'] !== 'fixed'): ?>
        <p class="rec-group"><?= e(date('D, M j', strtotime($cur['date']))) ?> · <?= $cur['key'] === Shift::NIGHT ? 'Night' : 'Day' ?> shift</p>
        <p class="rec-clear text-sm text-muted">No issues. All clear.</p>
<?php endif; ?>
<?php $group = ''; foreach ($view as $r): $head = date('D, M j', strtotime($r['shift_date'])) . ' · ' . ($r['shift'] === Shift::NIGHT ? 'Night' : 'Day') . ' shift'; ?>
<?php if ($head !== $group): $group = $head; ?>
        <p class="rec-group"><?= e($head) ?></p>
<?php endif; ?>
        <button type="button" class="rec-item" data-id="<?= (int) $r['id'] ?>" aria-pressed="<?= $r['id'] === $picked ? 'true' : 'false' ?>">
          <i class="rec-dot <?= $r['tone'] ?>" role="img" aria-label="<?= $r['fixed_at'] === null ? 'Open' : 'Fixed' ?>"></i>
          <span><b><?= e($r['machine']) ?></b><?php if ($r['verified'] && !$r['mailed']): ?><span class="rec-send">Send</span><?php endif; ?></span>
          <span class="text-xs text-muted"><?= e($r['line']) ?> · <?= e(date('M j', strtotime($r['shift_date']))) ?>, <?= $hm($r['first_seen']) ?><?= $r['verified'] ? ' · ' . e(MismatchRecord::causeText($r)) : '' ?></span>
<?php if ($r['pending']): ?>
          <span class="text-xs rec-auto">Auto email <?= $hm($r['auto']) ?></span>
<?php endif; ?>
        </button>
<?php endforeach; ?>
      </div>
      <div class="rec-main">
<?php foreach ($view as $r): ?>
      <article class="rec-detail" data-id="<?= (int) $r['id'] ?>"<?= $r['id'] === $picked ? '' : ' hidden' ?>>
        <header>
          <div>
            <h2><?= e($r['machine']) ?> · <?= e($r['line']) ?> <span class="badge <?= $r['fixed_at'] === null ? 'badge-danger' : 'badge-success' ?>"><?= $r['fixed_at'] === null ? 'Open' : 'Fixed' ?></span></h2>
            <p class="rec-when"><?= e(date('l, F j, Y', strtotime($r['shift_date']))) ?> · <?= $r['shift'] === Shift::NIGHT ? 'Night' : 'Day' ?> shift · <?= $hm($r['first_seen']) ?></p>
            <p class="text-sm text-muted rec-part"><span><?= e(implode(' · ', array_filter([(string) $r['part_code'], (string) $r['part_name']]))) ?></span><?php if ($r['mh']): ?><span>MH <?= e($r['mh']) ?></span><?php endif; ?></p>
          </div>
        </header>
        <div class="rec-body">
          <div class="rec-col">
        <dl class="rec-box">
          <div><dt>Planned</dt><dd><?= e((string) ($r['plan_material'] ?? '—')) ?></dd></div>
          <div class="is-bad"><dt>Loaded</dt><dd><?= e((string) ($r['loaded_material'] ?? '—')) ?></dd></div>
          <div><dt>Cause</dt><dd<?= $r['verified'] ? '' : ' class="text-muted"' ?>><?= e($r['verified'] ? MismatchRecord::causeText($r) : 'None yet') ?></dd></div>
          <div><dt>Auto email</dt><dd<?= $r['pending'] ? ' class="rec-auto"' : '' ?>><?= e($r['email']) ?></dd></div>
        </dl>
        <div class="rec-actions">
<?php if (in_array((int) $r['id'], $askable, true)): ?>
          <button class="btn" type="button" data-cause="<?= (int) $r['id'] ?>">Add cause</button>
<?php endif; ?>
<?php if ($mailer && $r['verified'] && !$r['mailed']): ?>
          <form method="post" action="<?= e(url('dashboard/record/send')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn" type="submit">Send email</button></form>
<?php endif; ?>
        </div>
          </div>
<?php // what happened, in time order; what is still to come last (2026-12-16)
$done = [[$r['first_seen'], 'is-bad', MismatchRecord::whyLabel($r['why'])]];
if ($r['verified']) { $done[] = [$r['verified_at'], 'is-done', $r['verified_by'] . ': ' . MismatchRecord::causeText($r)]; }
if ($r['fixed_at'] !== null) { $done[] = [$r['fixed_at'], 'is-done', MismatchRecord::statusLabel($r) . (trim((string) $r['fixed_by']) !== '' ? ' by ' . $r['fixed_by'] : '')]; }
if ($r['mailed']) { $done[] = [$r['mailed_at'], 'is-done', 'Emailed by ' . ($r['mailed_by'] ?? 'Auto')]; }
usort($done, fn (array $x, array $y) => strcmp((string) $x[0], (string) $y[0]));
if ($r['pending']) { $done[] = [$r['auto'], 'is-next', 'Auto email due']; }
if ($r['fixed_at'] === null) { $done[] = [null, 'is-next', 'Waiting for a fix']; }
?>
          <div class="rec-tl">
            <p class="rec-tl-h">Timeline</p>
            <ol class="rec-steps">
<?php foreach ($done as [$at, $class, $text]): ?>
              <li class="<?= $class ?>"><?= $at === null ? '' : '<b>' . $hm($at) . '</b> ' ?><?= e($text) ?></li>
<?php endforeach; ?>
            </ol>
          </div>
        </div>
      </article>
<?php endforeach; ?>
<?php if (!$rows): ?>
      <div class="rec-none"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg><b><?= $f['line'] !== '' || $f['q'] !== '' || $f['status'] === 'fixed' ? 'Nothing for these filters' : ($f['status'] === 'open' ? 'Nothing open' : 'Nothing different from the plan') ?></b><span class="text-sm text-muted">In the picked period.</span></div>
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
    for (const i of e.currentTarget.querySelectorAll('.rec-item')) i.setAttribute('aria-pressed', String(i === item));
    for (const d of document.querySelectorAll('.rec-detail')) d.hidden = d.dataset.id !== item.dataset.id;
    // on a phone the story is under the list: bring it up
    if (matchMedia('(max-width: 639px)').matches) document.querySelector('.rec-detail:not([hidden])')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
</script>
