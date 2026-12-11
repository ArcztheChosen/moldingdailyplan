<?php
// The links and Logout of the header's initials badge menu, by role. Requires: $user, $boss.
// The pages with a rail (Plan, Stock) are not repeated here: an Admin of Planner or of MH has Logout only (the user 2026-12-10).
?>
<?php if ($boss): // no Dashboard / Plan links here any more: every page has the rail with Board (and Plan from the Dashboard), the user 2026-12-11 ?>
<?php elseif (in_array($user['role'] ?? '', ['mh', 'scanner', 'viewer'], true)): // MH (2026-12-04), the scanner accounts (MH == scanner, 2026-12-10) and Viewer users ?>
          <a class="arc-menu-link" href="<?= e(url('stock')) ?>">Production stock</a>
<?php endif; ?>
          <form method="post" action="<?= e(url('logout')) ?>">
            <?= csrf_field() ?>
            <button class="arc-btn arc-menu-logout" type="submit">Logout</button>
          </form>
