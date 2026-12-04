<?php
// The Teams-style rail of the Plan pages (the user, 2026-11-28): Board, Plan, Notes, Preview (the Sheet preview: the Excel,
// its download, the sign-off / approval, any earlier plan). Requires: $railActive ('plan' | 'notes' | 'preview').
// Icons are hand-written inline SVG.
$railLinks = [
    'board' => ['dashboard', 'Board', '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
    'plan'  => ['planner', 'Plan', '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>'],
    'notes' => ['planner/notes', 'Notes', '<path d="M5 3h10l4 4v14H5z"/><path d="M9 11h6M9 15h6"/>'],
    'preview' => ['planner/preview', 'Preview', '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>'],
    'masterlist' => ['planner/masterlist', 'Masterlist', '<path d="M4 4h16v16H4z"/><path d="M4 9h16M4 14h16M9 4v16"/>'], // under Preview (the user, 2026-12-01)
];
?>
<nav class="teams-rail" aria-label="Plan pages">
<?php foreach ($railLinks as $key => [$path, $label, $icon]): ?>
  <a href="<?= e(url($path)) ?>"<?= $key === $railActive ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg><?= e($label) ?></a>
<?php endforeach; ?>
</nav>
