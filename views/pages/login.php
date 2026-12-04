<header class="auth-header">
  <img class="auth-logo" src="<?= e(asset('images/trc-logo.png')) ?>" width="112" height="72" alt="TRC logo" fetchpriority="high">
  <h1 class="auth-title"><?= e($app['planner_name']) ?></h1> <?php // the login title says Molding Daily Plan (the user, 2026-11-20); the tab title is the system name ?>
  <p class="text-sm text-muted"><?= e($app['tagline']) ?></p>
</header>

<div class="card auth-card">
  <form id="login-form" class="auth-form" method="post" action="<?= e(url()) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label class="label" for="employee_id">Employee ID</label>
      <div class="input-group">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 12h10"/></svg>
        <input class="input input-lg" id="employee_id" name="employee_id" type="text" autofocus required aria-describedby="employee_id_help"
               autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false"
               placeholder="Scan or enter Employee ID">
      </div>
      <p class="scan-status" id="employee_id_help"><span class="scan-dot" aria-hidden="true"></span>Scan your ID barcode or enter it manually.</p>
    </div>

    <button class="btn btn-lg btn-block" type="submit" disabled>Login
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
    </button>

<?php require __DIR__ . '/../components/alert.php'; ?>
  </form>
  <hr class="separator">
  <a class="btn btn-outline btn-lg btn-block" href="<?= e(url('board')) ?>">View board</a>
</div>

<footer class="auth-footer"><?= e($app['company']) ?> &middot; Authorized employees only</footer>
