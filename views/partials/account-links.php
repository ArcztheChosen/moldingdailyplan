<?php
// The links and Logout of the header's initials badge menu, by role. Requires: $user, $boss.
?>
<?php if ($boss): // Dashboard (moved from the header, the user 2026-12-04), Plan, Machine Board (/board, added 2026-11-25) and Settings, for the super admin and the sub admins it chose ?>
          <a class="arc-menu-link" href="<?= e(url('dashboard')) ?>">Dashboard</a>
          <a class="arc-menu-link" href="<?= e(url('planner')) ?>">Plan</a>
          <a class="arc-menu-link" href="<?= e(url('board')) ?>">Machine Board</a>
          <a class="arc-menu-link" href="<?= e(url('settings')) ?>">Settings</a>
<?php elseif (($user['role'] ?? '') === 'admin'): // any other admin: what its "Admin of" side allows (All / Planner / Viewer, 2026-12-04) ?>
          <a class="arc-menu-link" href="<?= e(url('dashboard')) ?>">Dashboard</a>
<?php if (Auth::inArea('planner')): ?>
          <a class="arc-menu-link" href="<?= e(url('planner')) ?>">Plan</a>
          <a class="arc-menu-link" href="<?= e(url('settings?tab=approvals')) ?>">Approvals</a>
<?php endif; ?>
<?php if (Auth::inArea('machines')): ?>
          <a class="arc-menu-link" href="<?= e(url('settings?tab=machines')) ?>">Machine log</a>
<?php endif; ?>
<?php endif; ?>
<?php if (in_array($user['role'] ?? '', ['admin', 'mh'], true) && Auth::inArea('stock')): // admins (not Admin of Planner) and MH (2026-12-04) ?>
          <a class="arc-menu-link" href="<?= e(url('stock')) ?>">Production stock</a>
<?php endif; ?>
          <form method="post" action="<?= e(url('logout')) ?>">
            <?= csrf_field() ?>
            <button class="arc-btn arc-menu-logout" type="submit">Logout</button>
          </form>
