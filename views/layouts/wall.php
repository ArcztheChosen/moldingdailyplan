<?php
// Layout for the public read-only board (no login): logo and name only, no user, no menu.
// Requires: $page, $title, $description, $noindex, $app. Optional: $script
?>
<!doctype html>
<html lang="en">
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="app-body app-wide">
  <header class="arc-header">
    <div class="arc-header-top">
      <img class="arc-header-logo" src="<?= e(asset('images/trc-logo.png')) ?>" width="40" height="26" alt="TRC logo">
      <div class="arc-header-title">
        <div class="arc-header-name"><?= e($app['name']) ?></div>
        <p class="arc-header-sub">Machine board</p>
      </div>
<?php if (!empty($diffPage)): ?>
      <a class="arc-btn arc-back" id="diff_back" href="<?= e(url('board')) ?>">Board</a>
<?php elseif (Auth::user()): // signed in (from the sidebar, 2026-12-10): back to the Dashboard, not "Login" ?>
      <a class="arc-btn arc-back" href="<?= e(url('dashboard')) ?>">Dashboard</a>
<?php else: ?>
      <a class="arc-btn arc-back" href="<?= e(url()) ?>">Login</a>
<?php endif; ?>
    </div>
  </header>
  <main class="container">
    <div class="page-content">
<?php require __DIR__ . '/../' . $page . '.php'; ?>
    </div>
    <footer class="app-footer"><?= e($app['brand'] . ' ' . $app['name'] . ' · Developed by ' . $app['credit']) ?></footer>
  </main>
<?php if ($script): ?>
  <script type="module" src="<?= e(asset('js/' . $script . '.js')) ?>"></script>
<?php endif; ?>
  <script defer src="<?= e(asset('js/modules/update-notice.js')) ?>" data-version-url="<?= e(url('version')) ?>" data-board></script>
</body>
</html>
