<?php
// The account menu's links and Logout, by role: the header's initials badge menu and the Scanner's side sheet (2026-12-04).
// Requires: $user, $boss. Optional: $withDashboard (the side sheet: the Dashboard link the header shows in its nav).
?>
<?php if (!empty($withDashboard) && ($user['role'] ?? '') !== 'scanner'): // scanner users have no Dashboard (the user, 2026-12-02) ?>
          <a class="arc-menu-link" href="<?= e(url('dashboard')) ?>">Dashboard</a>
<?php endif; ?>
<?php if ($boss): // the initials badge menu: Plan, Scanner, Machine Board (/board, added 2026-11-25) and Settings, for the super admin and the sub admins it chose ?>
          <a class="arc-menu-link" href="<?= e(url('planner')) ?>">Plan</a>
<?php if (AppSettings::on('scanner_on')): // Settings -> General "Scanner" (2026-12-04) ?>
          <a class="arc-menu-link" href="<?= e(url('scanner')) ?>">Scanner</a>
<?php endif; ?>
          <a class="arc-menu-link" href="<?= e(url('board')) ?>">Machine Board</a>
          <a class="arc-menu-link" href="<?= e(url('settings')) ?>">Settings</a>
<?php elseif (($user['role'] ?? '') === 'admin'): // any other admin: Plan, Scanner (2026-12-01) and its Settings tab, each only on its side ("Admin of", 2026-12-01) ?>
<?php if (Auth::inArea('planner')): ?>
          <a class="arc-menu-link" href="<?= e(url('planner')) ?>">Plan</a>
<?php endif; ?>
<?php if (Auth::inArea('scanner') && AppSettings::on('scanner_on')): ?>
          <a class="arc-menu-link" href="<?= e(url('scanner')) ?>">Scanner</a>
<?php endif; ?>
<?php if (Auth::inArea('planner')): ?>
          <a class="arc-menu-link" href="<?= e(url('settings?tab=approvals')) ?>">Approvals</a>
<?php else: ?>
          <a class="arc-menu-link" href="<?= e(url('settings?tab=machines')) ?>">Machine log</a>
<?php endif; ?>
<?php endif; ?>
          <form method="post" action="<?= e(url('logout')) ?>">
            <?= csrf_field() ?>
            <button class="arc-btn arc-menu-logout" type="submit">Logout</button>
          </form>
