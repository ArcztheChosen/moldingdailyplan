<?php
// The links and Logout of the header's initials badge menu, by role. Requires: $user, $boss.
// The pages with a rail (Plan, Stock) are not repeated here: an Admin of Planner or of MH has Logout only (the user 2026-12-10).
?>
<?php if ($boss): // Dashboard (moved from the header, the user 2026-12-04), Plan, for the super admin and the sub admins of Admin; Machine Board, Production stock and Settings are on the sidebar (2026-12-10) ?>
<?php if (!in_array($page, ['pages/dashboard', 'pages/settings'], true)): // not on the Dashboard or Settings: their sidebar has Board and Plan (the user 2026-12-10) ?>
          <a class="arc-menu-link" href="<?= e(url('dashboard')) ?>">Dashboard</a>
          <a class="arc-menu-link" href="<?= e(url('planner')) ?>">Plan</a>
<?php endif; ?>
<?php elseif (in_array($user['role'] ?? '', ['mh', 'scanner', 'viewer'], true)): // MH (2026-12-04), the scanner accounts (MH == scanner, 2026-12-10) and Viewer users ?>
          <a class="arc-menu-link" href="<?= e(url('stock')) ?>">Production stock</a>
<?php endif; ?>
          <form method="post" action="<?= e(url('logout')) ?>">
            <?= csrf_field() ?>
            <button class="arc-btn arc-menu-logout" type="submit">Logout</button>
          </form>
