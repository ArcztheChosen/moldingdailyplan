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
<?php if (Auth::may('overall')) $railLinks['tvboard'] = ['board', 'Machine Board', '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>']; // out of the badge menu (the user 2026-12-10) ?>
<?php if (in_array(Auth::user()['role'] ?? '', ['admin', 'planner'], true)) $railLinks['record'] = ['dashboard/record', 'Issues', '<path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/>']; // every different from plan, for admins and planners (the user 2026-12-16) ?>
<?php if (isset($railLinks['record'])) $railCounts['record'] = count(MismatchRecord::waiting()); // the red number: rows with no cause yet (the user 2026-12-16) ?>
<?php if ((Auth::user()['role'] ?? '') === 'admin' && SettingsController::tabs() !== [] && ($railCounts['settings'] = SettingsController::waiting() + SettingsController::mailFailing()) >= 0) $railLinks['settings'] = ['settings', 'Settings', '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>']; // every admin with a Settings tab, last item (the user 2026-12-10) ?>
<nav class="teams-rail" aria-label="Stock pages">
<?php if (!Auth::inArea('history')) unset($railLinks['history']); // Viewer: no History (the user 2026-12-10) ?>
<?php if (!Auth::inArea('stock')) $railLinks = ['board' => $railLinks['board']]; // an admin with no Admin of yet: Board only, so its Dashboard has the same sidebar as the others (2026-12-10) ?>
<?php if (in_array(Auth::user()['role'] ?? '', ['admin', 'planner'], true)) $railLinks['output'] = ['output', 'Output', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>']; // Output per line: admins and planners only (the user 2026-12-16) ?>
<?php if (Auth::user()['role'] === 'admin' && SettingsController::mhOnly()) $railLinks['users'] = ['stock/users', 'Users', '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>']; // Admin of MH: its Users, out of Settings (2026-12-10) ?>
<?php foreach ($railLinks as $key => [$path, $label, $icon]): ?>
  <a href="<?= e(url($path)) ?>"<?= $key === 'settings' ? ' class="rail-bottom"' : '' ?><?= $key === $railActive ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg><?= e($label) ?><?php $n = $railCounts[$key] ?? 0; if ($n > 0): // a red number while something waits there (2026-12-10) ?><span class="tab-count" aria-label="<?= $n ?> waiting"><?= $n ?></span><?php endif; ?></a>
<?php endforeach; ?>
</nav>
<script>window.placeAccount && window.placeAccount(document.currentScript.previousElementSibling);</script><?php // the account circle to the bottom of this rail at once (layout app.php) ?>
