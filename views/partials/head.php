<?php
// Requires: $title, $description, $noindex
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<?php if ($noindex): ?>
<meta name="robots" content="noindex, nofollow">
<?php else:
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $canonical = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url(); ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<?php endif; ?>
<link rel="icon" type="image/png" href="<?= e(asset('images/favicon.png')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
