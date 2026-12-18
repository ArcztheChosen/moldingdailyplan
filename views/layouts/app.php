<?php
// Layout for pages behind login: the Arc header (logo, title, nav links, Online pill, initials badge, Logout) and the page. No sidebar.
// Requires: $page, $title, $description, $noindex, $app. Optional: $script
$user = Auth::user();
// Only pages that exist go here (a link to a missing page is a 404): Dashboard for everyone, Plan for admin and planner users.
$nav = ['Dashboard' => 'dashboard'];
if (in_array($user['role'] ?? '', ['admin', 'planner'], true)) {
    $nav['Plan'] = 'planner';
}
$boss = Auth::may('overall'); // the super admin and the sub admins of Admin: every link in the badge menu (the user, 2026-11-19 and 2026-12-10)
if ($boss || ($user['role'] ?? '') === 'admin') {
    $nav = []; // Dashboard, Plan and Settings are in the menu of the initials badge; plain admins too (the user, 2026-12-01; Dashboard moved there 2026-12-04)
} elseif (($user['role'] ?? '') === 'planner') {
    unset($nav['Dashboard']); // planner staff: the Plan pages' rail has Board (the user, 2026-11-28)
} elseif (in_array($user['role'] ?? '', ['mh', 'logistics', 'scanner', 'viewer'], true)) {
    $nav = []; // MH, Logistics and the old scanner account: the Dashboard they land on; MH opens Production stock from the badge menu (2026-12-04)
}
if (in_array($page, ['pages/dashboard', 'pages/planner-machine', 'pages/planner-notes', 'pages/planner-preview', 'pages/planner-masterlist','pages/stock', 'pages/stock-loaded', 'pages/stock-history', 'pages/stock-preview', 'pages/output', 'pages/conversion', 'pages/conversion-preview'], true)) {
    unset($nav['Dashboard']); // every user: on the Dashboard itself, and the Plan and Stock pages' rail has Board (the user, 2026-11-28; Stock 2026-12-04)
}
$accountMenu = $user !== null; // every role opens a menu from the initials badge with Logout; scanner users too since 2026-12-01 (the user: "ilipat mo sa bilog"; was a plain Logout button)
$nameParts = preg_split('/\s+/', trim($user['full_name'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
$initials = mb_strtoupper(mb_substr($nameParts[0] ?? '', 0, 1) . (count($nameParts) > 1 ? mb_substr(end($nameParts), 0, 1) : ''));
?>
<!doctype html>
<html lang="en">
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="app-body<?= !empty($wide) ? ' page-wide' : '' ?>"><?php // page-wide: the Dashboard uses the whole screen width, like /board ?>
  <header class="arc-header">
    <div class="arc-header-top">
      <img class="arc-header-logo" src="<?= e(asset('images/trc-logo.png')) ?>" width="40" height="26" alt="TRC logo">
      <div class="arc-header-title">
        <div class="arc-header-name"><?= e($heading ?? $app['name']) ?></div>
        <p class="arc-header-sub"><?= e($user['full_name'] ?? '') ?></p>
      </div>
<?php if ($nav !== []): // no empty nav (scanner users, 2026-12-02) ?>
      <nav class="arc-header-nav" aria-label="Main">
<?php foreach ($nav as $label => $path): ?>
        <a href="<?= e(url($path)) ?>"<?= $page === 'pages/' . $path ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
      </nav>
<?php endif; ?>
<?php if (!empty($diffPage)): // Different from plan: the way back sits beside the bell (the user, 2026-12-08); dashboard.js keeps its ?shift= ?>
      <a class="btn btn-ghost btn-sm" id="diff_back" href="<?= e(url('dashboard')) ?>" aria-label="Back to Dashboard">← <span class="back-word">Dashboard</span></a>
<?php endif; ?>
<?php if (!empty($bell)): // the Dashboard: a bell with a red dot when a machine is not the same as the plan (dashboard.js renderAlerts; in the navbar, the user, 2026-11-23) ?>
      <div class="bell-wrap">
        <button class="btn btn-ghost btn-sm bell" type="button" id="alert_bell" aria-haspopup="true" aria-expanded="false" aria-controls="alert_menu" aria-label="No alerts">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
          <span class="bell-dot" hidden></span>
        </button>
        <div class="bell-menu" id="alert_menu" hidden></div>
      </div>
<?php endif; ?>
<?php if ($accountMenu): ?>
      <div class="arc-account">
        <button class="arc-avatar" type="button" id="account_btn" aria-haspopup="true" aria-expanded="false" aria-controls="account_menu" aria-label="Open account menu" title="<?= e($user['full_name'] ?? '') ?>"><?= e($initials) ?></button>
        <span class="arc-dot" role="status" id="connection-pill">Online</span><?php // Online = a green dot on the badge, red when offline (the user, 2026-12-01); the text is for screen readers and the hover title ?>
        <div class="arc-menu" id="account_menu" hidden>
          <p class="arc-menu-name"><?= e($user['full_name'] ?? '') ?></p>
          <p class="arc-menu-role"><?= e(Auth::roleLabel()) ?></p>
<?php require __DIR__ . '/../partials/account-links.php'; ?>
        </div>
      </div>
<?php endif; ?>
    </div>
  </header>
  <script>
    // Option B (the user 2026-12-10): on a page with a rail the circle sits at the bottom of the rail, its menu opening to the
    // right; without a rail (Settings, viewers) or under 900px, where the rail is hidden, it stays in the header. Called by the
    // rail partials right after the rail, so it is there at once, not after a long page (the Masterlist) has loaded.
    window.placeAccount = function (rail) {
      var account = document.querySelector('.arc-account'), home = document.querySelector('.arc-header-top');
      if (!account || !home) return;
      var wide = window.matchMedia('(min-width: 900px)');
      // Under 900px the rail is hidden: its links (icons, active page, waiting counts) are copied into the circle's menu
      // (option A, the user 2026-12-11); CSS shows them only there. A menu link to the same page is hidden then (is-dup).
      var role = document.querySelector('#account_menu .arc-menu-role');
      if (role && !document.querySelector('.menu-rail')) {
        var list = document.createElement('nav'), hrefs = {};
        list.className = 'menu-rail'; list.setAttribute('aria-label', rail.getAttribute('aria-label') || 'Pages');
        rail.querySelectorAll(':scope > a').forEach(function (a) {
          var c = a.cloneNode(true); c.className = 'arc-menu-link'; c.removeAttribute('id'); list.appendChild(c); hrefs[a.getAttribute('href')] = 1;
        });
        role.after(list);
        document.querySelectorAll('#account_menu > a.arc-menu-link').forEach(function (a) { if (hrefs[a.getAttribute('href')]) a.classList.add('is-dup'); });
      }
      var place = function () {
        var menu = document.getElementById('account_menu'), btn = document.getElementById('account_btn');
        if (menu) { menu.hidden = true; btn.setAttribute('aria-expanded', 'false'); }
        (wide.matches ? rail : home).appendChild(account);
      };
      wide.addEventListener('change', place); place();
    };
    // shortcut: navigator.onLine only knows the network adapter, not the server; switch to a ping route if that is needed.
    document.addEventListener('DOMContentLoaded', function () { // after the page
      var pill = document.getElementById('connection-pill');
      function show() {
        pill.textContent = pill.title = navigator.onLine ? 'Online' : 'Offline';
        pill.classList.toggle('is-offline', !navigator.onLine);
      }
      addEventListener('online', show); addEventListener('offline', show); show();

      var btn = document.getElementById('account_btn'), menu = document.getElementById('account_menu');
      if (!btn) return;
      function toggle(open) { menu.hidden = !open; btn.setAttribute('aria-expanded', String(open)); }
      btn.addEventListener('click', function () { toggle(menu.hidden); });
      document.addEventListener('click', function (e) { if (!menu.hidden && !e.target.closest('.arc-account')) toggle(false); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !menu.hidden) { toggle(false); btn.focus(); } });
    });
  </script>
  <main class="container">
    <footer class="app-footer"><?php // first in the HTML, shown last (CSS order): a page that fits the window has its height before the long page arrives, so the rail does not shrink after loading (the user 2026-12-10) ?><?= e($app['brand'] . ' ' . $app['name'] . ' · Developed by ' . $app['credit']) ?></footer>
    <div class="page-content">
<?php // Send for verify (the user, 2026-12-09): a pop-up then a toast instead of the amber banner; js/modules/signoff-notice.js asks /signoff/waiting. Not on the Sheet preview itself. ?>
<?php if (in_array($user['role'] ?? '', ['admin', 'planner'], true) && $page !== 'pages/planner-preview'): ?><script type="module" src="<?= e(asset('js/modules/signoff-notice.js')) ?>" data-url="<?= e(url('signoff/waiting')) ?>"></script><?php endif; ?>
<?php // Different from plan with no cause yet: the planners' pop-up (the user, 2026-12-16); js/modules/mismatch-notice.js. ?>
<?php if (MismatchRecord::canVerify()): ?><script type="module" src="<?= e(asset('js/modules/mismatch-notice.js')) ?>" data-url="<?= e(url('mismatch/waiting')) ?>" data-post="<?= e(url('mismatch/verify')) ?>" data-issues="<?= e(url('dashboard/record')) ?>" data-token="<?= e(Auth::csrfToken()) ?>"></script><?php endif; ?>
<?php require __DIR__ . '/../' . $page . '.php'; ?>
    </div>
  </main>
<?php if ($script): ?>
  <script type="module" src="<?= e(asset('js/' . $script . '.js')) ?>"></script>
<?php endif; ?>
  <script type="module" src="<?= e(asset('js/modules/rail-slide.js')) ?>"></script>
  <script type="module" src="<?= e(asset('js/modules/refresh-spin.js')) ?>"></script>
  <script defer src="<?= e(asset('js/modules/update-notice.js')) ?>" data-version-url="<?= e(url('version')) ?>"></script>
</body>
</html>
