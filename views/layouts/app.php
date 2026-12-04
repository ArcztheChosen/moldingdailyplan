<?php
// Layout for pages behind login: the Arc header (logo, title, nav links, Online pill, initials badge, Logout) and the page. No sidebar.
// Requires: $page, $title, $description, $noindex, $app. Optional: $script
$user = Auth::user();
// Only pages that exist go here (a link to a missing page is a 404): Dashboard for everyone, Scanner for admin and scanner users.
$nav = ['Dashboard' => 'dashboard'];
if (in_array($user['role'] ?? '', ['admin', 'planner'], true)) {
    $nav['Plan'] = 'planner';
}
if (in_array($user['role'] ?? '', ['admin', 'scanner'], true)) {
    $nav['Scanner'] = 'scanner';
}
$boss = Auth::isSuperAdmin() || Auth::isSubAdmin(); // a sub admin gets the super admin's look, with a limited Settings (the user, 2026-11-19)
if ($boss || ($user['role'] ?? '') === 'admin') {
    $nav = ['Dashboard' => 'dashboard']; // Plan, Scanner (and Settings) are in the menu of the initials badge; plain admins too (the user, 2026-12-01)
} elseif (($user['role'] ?? '') === 'planner') {
    unset($nav['Dashboard']); // planner staff: the Plan pages' rail has Board (the user, 2026-11-28)
} elseif (($user['role'] ?? '') === 'scanner') {
    $nav = []; // scanner users only scan: no Dashboard, and no link to the Scanner they are on (the user, 2026-12-02)
}
if (in_array($page, ['pages/dashboard', 'pages/planner-machine', 'pages/planner-notes', 'pages/planner-preview', 'pages/planner-masterlist'], true)) {
    unset($nav['Dashboard']); // every user: on the Dashboard itself, and the Plan pages' rail has Board (the user, 2026-11-28)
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
<?php if (empty($bare)): ?>
  <header class="arc-header">
    <div class="arc-header-top">
      <img class="arc-header-logo" src="<?= e(asset('images/trc-logo.png')) ?>" width="40" height="26" alt="TRC logo">
      <div class="arc-header-title">
        <div class="arc-header-name"><?= e($heading ?? $app['name']) ?></div>
        <p class="arc-header-sub"><?= e($headerSub ?? ($user['full_name'] ?? '')) ?><?php // $headerSub: the Scanner adds the date (2026-12-02) ?></p>
      </div>
<?php if ($nav !== []): // no empty nav (scanner users, 2026-12-02) ?>
      <nav class="arc-header-nav" aria-label="Main">
<?php foreach ($nav as $label => $path): ?>
        <a href="<?= e(url($path)) ?>"<?= $page === 'pages/' . $path ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
      </nav>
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
          <p class="arc-menu-role"><?= e(Auth::isSuperAdmin() ? 'Super admin' : (Auth::isSubAdmin() ? 'Sub admin' : ucfirst($user['role'] ?? ''))) ?></p>
<?php require __DIR__ . '/../partials/account-links.php'; ?>
        </div>
      </div>
<?php endif; ?>
    </div>
  </header>
<?php else: // $bare (the Scanner, option A, the user 2026-12-04: "tanggalin natin ang header ... burger"): no header; the page's ☰ (#menu_btn) opens this side sheet ?>
  <dialog class="side-sheet" id="side_menu" aria-label="Menu"><div class="side-sheet-body">
    <p class="arc-menu-name"><?= e($user['full_name'] ?? '') ?></p>
    <p class="arc-menu-role"><?= e($headerSub ?? '') ?> · <span id="connection-pill" role="status">Online</span></p>
<?php $withDashboard = true; require __DIR__ . '/../partials/account-links.php'; ?>
  </div></dialog>
<?php endif; ?>
  <script>
    // shortcut: navigator.onLine only knows the network adapter, not the server; switch to a ping route if that is needed.
    document.addEventListener('DOMContentLoaded', function () { // after the page: the Scanner's ☰ comes after this script
      var pill = document.getElementById('connection-pill'), dot = document.getElementById('menu_dot');
      function show() {
        pill.textContent = pill.title = navigator.onLine ? 'Online' : 'Offline';
        pill.classList.toggle('is-offline', !navigator.onLine);
        if (dot) dot.classList.toggle('is-offline', !navigator.onLine); // the green / red dot on the Scanner's ☰
      }
      addEventListener('online', show); addEventListener('offline', show); show();

      var sheet = document.getElementById('side_menu'), menuBtn = document.getElementById('menu_btn');
      if (sheet && menuBtn) {
        menuBtn.addEventListener('click', function () { sheet.showModal(); });
        sheet.addEventListener('click', function (e) { if (e.target === sheet) sheet.close(); }); // a tap on the shade outside the sheet
      }

      var btn = document.getElementById('account_btn'), menu = document.getElementById('account_menu');
      if (!btn) return;
      function toggle(open) { menu.hidden = !open; btn.setAttribute('aria-expanded', String(open)); }
      btn.addEventListener('click', function () { toggle(menu.hidden); });
      document.addEventListener('click', function (e) { if (!menu.hidden && !e.target.closest('.arc-account')) toggle(false); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !menu.hidden) { toggle(false); btn.focus(); } });
    });
  </script>
  <main class="container">
    <div class="page-content">
<?php // Send for verify (option B, the user 2026-11-26): an amber banner for the admins a plan waits for; not on the Sheet preview itself ?>
<?php foreach (in_array($user['role'] ?? '', ['admin', 'planner'], true) && $page !== 'pages/planner-preview' ? PlanSignoff::waiting((int) $user['id']) : [] as $w): ?>
      <div class="alert signoff-banner" data-type="warning" role="status">
        <span class="text-sm">Plan <?= e(date('D M j', strtotime($w['shift']['date']))) ?> · <?= e($w['shift']['label']) ?> <?= $w['kind'] === 'verify' ? 'is waiting for your verify · sent by ' : 'is verified and waiting for your receive · verified by ' ?><?= e($w['by']) ?></span>
        <a class="btn btn-sm btn-outline" href="<?= e(url('planner/preview?date=' . $w['shift']['date'] . '&shift=' . $w['shift']['key'])) ?>">Open</a>
      </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../' . $page . '.php'; ?>
    </div>
    <footer class="app-footer"><?= e($app['brand'] . ' ' . $app['name'] . ' · Developed by ' . $app['credit']) ?></footer>
  </main>
<?php if ($script): ?>
  <script type="module" src="<?= e(asset('js/' . $script . '.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
