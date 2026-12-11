<?php
// The automatic emails are failing (MailJobs::lastProblem(), the user 2026-12-11: "makikita natin na may failed at maayos
// agad"). Shown in Settings -> General (the super admin; the user 2026-12-11: not on top of every page) until an email
// goes out again. Requires $mailProblem.
$svg = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
?>
<div class="alert mail-problem" data-type="error" role="alert">
  <svg <?= $svg ?> class="alert-icon i-error"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>
  <div class="alert-body">
    <strong class="alert-title">Emails are not being sent since <?= e(date('M j, H:i', (int) $mailProblem['since'])) ?></strong>
    <span class="alert-text"><?= e($mailProblem['message']) ?></span>
    <span class="alert-text">An expired App Password? Run bin\set-mail-pass.bat on the server and type the new one, then press <a href="<?= e(url('settings?tab=alerts')) ?>">Send a test in Settings → Alerts</a>. This goes away once an email is sent.</span>
  </div>
</div>
