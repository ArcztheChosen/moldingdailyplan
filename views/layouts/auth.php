<?php // Layout for pages without a sidebar (login, errors). Requires: $page, $title, $description, $noindex, $script ?>
<!doctype html>
<html lang="en">
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="auth-page">
  <main class="auth">
<?php require __DIR__ . '/../' . $page . '.php'; ?>
  </main>
<?php if ($script): ?>
  <script type="module" src="<?= e(asset('js/' . $script . '.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
