<header class="auth-header">
  <h1 class="auth-title"><?= e($heading ?? 'Access denied') ?></h1>
  <p class="text-sm text-muted"><?= e($message ?? 'Your role does not have access to this page.') ?></p>
</header>
<p class="auth-actions"><a class="btn btn-outline" href="<?= e(url('dashboard')) ?>">Back to dashboard</a></p>
