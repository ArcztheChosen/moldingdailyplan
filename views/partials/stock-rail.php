<?php
// The Teams rail of the Stock pages (2026-12-04): Board, Stock, Loaded, History, Preview. Requires: $railActive ('stock' | 'loaded' | 'history' | 'preview'). Icons are hand-written inline SVG.
$railLinks = [
    'board'  => ['dashboard', 'Board', '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
    'stock'  => ['stock', 'Stock', '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>'],
    'loaded' => ['stock/loaded', 'Loaded', '<path d="M12 3v10M8 9l4 4 4-4"/><path d="M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/>'],
    'history' => ['stock/history', 'History', '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>'],
    'preview' => ['stock/preview', 'Preview', '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>'],
];
?>
<nav class="teams-rail" aria-label="Stock pages">
<?php foreach ($railLinks as $key => [$path, $label, $icon]): ?>
  <a href="<?= e(url($path)) ?>"<?= $key === $railActive ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg><?= e($label) ?></a>
<?php endforeach; ?>
</nav>
