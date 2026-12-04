<?php
// Alert. Requires: $alertType ('success'|'info'|'warning'|'error', or '' to hide it), $alertMessage.
// Color and icon follow data-type (see .alert in public/assets/css/app.css), so JS can switch them.
$alertLabels = ['success' => 'Success', 'info' => 'Info', 'warning' => 'Warning', 'error' => 'Error'];
$svg = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
?>
<div id="alert" class="alert" role="alert" data-type="<?= e($alertType) ?>"<?= $alertType === '' ? ' hidden' : '' ?>>
  <svg <?= $svg ?> class="alert-icon i-success"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
  <svg <?= $svg ?> class="alert-icon i-info"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
  <svg <?= $svg ?> class="alert-icon i-warning"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/></svg>
  <svg <?= $svg ?> class="alert-icon i-error"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>
  <div class="alert-body">
    <strong class="alert-title" data-alert-label><?= e($alertLabels[$alertType] ?? '') ?></strong>
    <span class="alert-text" data-alert-message><?= e($alertMessage) ?></span>
  </div>
</div>
