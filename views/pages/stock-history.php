<?php
// Stock -> History (the user, 2026-12-08): every molding area movement of a date range, a list by day (Apple + Teams, design A, 2026-12-17) that loads 10 more as it is scrolled, and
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
    foreach ($options as $value => $text) {
        echo '<option value="' . e((string) $value) . '"' . ((string) $value === $f[$name] ? ' selected' : '') . '>' . e((string) $text) . '</option>';
    }
    echo '</select>';
};
?>
<div class="teams-page">
<?php $railActive = 'history'; require __DIR__ . '/../partials/stock-rail.php'; ?>
<div class="teams-main hist-apple">
  <div class="page-header">
    <div>
      <h1 class="page-title">History</h1>
      <p class="text-sm text-muted">Every movement of the molding area stock. The Excel file has the rows picked here.</p>
    </div>
    <a class="btn btn-sm btn-xlsx" aria-label="Download Excel (.xlsx)" href="<?= e(url('stock/history/excel?' . http_build_query($query))) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M8 11l4 4 4-4"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>Excel</a>
  </div>

<?php [$alertType, $alertMessage] = $error ? ['error', $error] : ['', '']; require __DIR__ . '/../components/alert.php'; ?>

  <div class="card history table-card">
    <div class="table-bar">
      <form class="history-pick" method="get" action="<?= e(url('stock/history')) ?>">
        <label class="text-xs text-muted">From <input class="input" type="date" name="from" value="<?= e($f['from']) ?>"></label>
        <label class="text-xs text-muted">To <input class="input" type="date" name="to" value="<?= e($f['to']) ?>"></label>
<?php $pick('action', 'Action', 'All actions', array_combine($actions, array_map([StockService::class, 'actionName'], $actions))); ?>
<?php $pick('form', 'Form', 'All forms', $forms); ?>
<?php $pick('line', 'Line', 'All lines', array_combine(array_keys($machines), array_keys($machines))); ?>
<?php if (isset($machines[$f['line']])) { $pick('machine', 'Machine', 'All machines', array_combine($machines[$f['line']], $machines[$f['line']])); } // Line first, then its machines ?>
        <span class="search-field"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg><input class="input" type="search" name="q" value="<?= e($f['q']) ?>" maxlength="60" placeholder="Search material, sack, By or note" aria-label="Search"></span><?php // a search icon inside the box (the user 2026-12-10) ?>
        <noscript><button class="btn btn-sm" type="submit">Show</button></noscript>
      </form>
      <nav class="table-pager text-xs text-muted" aria-label="Pages"><span><?= $total ? ($first + 1) . '–' . min($total, $first + StockService::IN_PAGE) . ' of ' . $total : '0 rows' ?></span><?= $arrow($pageNo > 1, $pageNo - 1, '‹', 'Newer') ?><span aria-current="page"><?= $pageNo ?></span><?= $arrow($pageNo < $pages, $pageNo + 1, '›', 'Older') ?></nav>
    </div>

    <div class="hist-list" tabindex="0" aria-label="Movements" data-page="<?= (int) $pageNo ?>" data-pages="<?= (int) $pages ?>" data-total="<?= (int) $total ?>">
<?php $day = ''; foreach ($history['rows'] as $r): $sign = StockService::sign($r['action'], $r['note'], $r['kg']); $at = strtotime($r['at']); ?>
<?php if (($d = date('l, F j', $at)) !== $day): $day = $d; ?>
      <h2 class="hist-day"><?= e($day) ?></h2>
<?php endif; ?>
      <article class="hist-item">
        <span class="hist-icon<?= $sign < 0 ? ' is-out' : ($sign > 0 ? ' is-in' : '') ?>" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $sign < 0 ? 'M7 17 17 7M8 7h9v9' : ($sign > 0 ? 'M17 7 7 17M16 17H7V8' : 'M5 12h14') ?>"/></svg></span>
        <div class="hist-body">
          <b><?= e($r['name']) ?></b>
          <p class="text-xs text-muted"><?= e(implode(' · ', array_filter([StockService::actionName($r['action']), $forms[$r['form']] ?? $r['form'], (string) ($r['machine'] ?? ''), $r['sack'] !== null && $r['sack'] !== '' ? 'sack ' . $r['sack'] : '', date('H:i', $at)]))) ?><?= $r['note'] !== '' ? ' · ' . e($r['note']) : '' ?></p>
        </div>
<?php if ((string) ($r['by'] ?? '') !== ''): ?>
        <span class="hist-by"><?= who_badge($r['by']) ?></span>
<?php endif; ?>
        <div class="hist-kg">
          <b class="<?= $sign < 0 ? 'is-out' : ($sign > 0 ? 'is-in' : '') ?>"><?= $sign < 0 ? '−' : ($sign > 0 ? '+' : '') ?><?= number_format(abs($r['kg']), 2) ?> kg</b>
          <span class="text-xs text-muted"><?= number_format($r['left'], 2) ?> after</span>
        </div>
      </article>
<?php endforeach; ?>
<?php if ($history['rows'] === [] && !$error): ?>
      <p class="hist-none text-muted">No movement in these dates.</p>
<?php endif; ?>
    </div>
  </div>
</div>
</div>
<script>
  // a date or a pick shows at once, like the other Stock pages (Enter does it for the search)
  document.querySelector('.history-pick').addEventListener('change', (e) => e.currentTarget.requestSubmit());

  // Scroll loading (the user, 2026-12-17): the server reads 10 rows at a time; the next 10 come when the end is near.
  // shortcut: by page number, so a movement saved while scrolling can repeat one row; switch to "older than id" if that is noticed.
  const list = document.querySelector('.hist-list'), pager = document.querySelector('.hist-apple .table-pager');
  let page = Number(list.dataset.page);
  const pages = Number(list.dataset.pages), total = Number(list.dataset.total);
  const more = document.createElement('p');
  more.className = 'hist-more text-xs text-muted';
  more.setAttribute('role', 'status');
  const count = () => { pager.textContent = total ? list.querySelectorAll('.hist-item').length + ' of ' + total : '0 rows'; };
  if (page === 1 && pages > 1) { // an old ?p= link keeps its page links
    count();
    list.append(more);
    const watch = new IntersectionObserver(([end]) => { if (end.isIntersecting) next(); }, { root: list, rootMargin: '0px 0px 200px' });
    async function next() {
      watch.unobserve(more);
      more.textContent = 'Loading…';
      const url = new URL(location.href);
      url.searchParams.set('p', page + 1);
      try {
        const res = await fetch(url);
        const fresh = res.ok && new DOMParser().parseFromString(await res.text(), 'text/html').querySelector('.hist-list');
        if (!fresh || Number(fresh.dataset.page) !== page + 1) throw new Error('no rows'); // signed out or an error page
        const last = [...list.querySelectorAll('.hist-day')].pop()?.textContent;
        for (const el of [...fresh.children]) if (!(el.matches('.hist-day') && el.textContent === last)) more.before(el);
        page++;
        count();
        more.textContent = '';
        if (page < pages) watch.observe(more); else more.textContent = 'End of the list';
      } catch {
        more.textContent = 'Could not load more. ';
        const again = more.appendChild(document.createElement('button'));
        again.type = 'button';
        again.className = 'btn btn-sm btn-outline';
        again.textContent = 'Try again';
        again.addEventListener('click', next);
      }
    }
    watch.observe(more);
  }
</script>
