<?php $svg = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"'; ?>
<?php $kbd = fn (string $for, string $mode = 'text') => '<button class="kbd-btn" type="button" data-kbd-for="' . $for . '" data-mode="' . $mode . '" aria-pressed="false" aria-label="Type with the keyboard" title="Type with the keyboard"><svg ' . $svg . '><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M6 9h.01M10 9h.01M14 9h.01M18 9h.01M6 13h.01M18 13h.01M8 16h8"/></svg></button>'; // Zebra phones: no keyboard on a scan field unless asked (the user, 2026-12-01) ?>
<?php $shift = Shift::current(); ?>
<?php if (($test = TestData::bannerText($shift)) !== null): // Settings -> Test data (2026-11-23): this shift's plan has test runs ?>
<p class="test-banner" role="status"><b><?= e($test) ?></b><span>Clear it in Settings → Test data.</span></p>
<?php endif; ?>
<?php // Machine -> Material only (the user, 2026-12-01). Layout A (2026-11-19): only the step to do now is big, done steps shrink to chips, the runs of the
      // machine show as a queue (NOW / NEXT / DONE, Run 1 before Run 2), and every answer is the result card (alert option B). ?>
<div class="scan-flow" id="scan-flow"
     data-token="<?= e(Auth::csrfToken()) ?>"
     data-shift="<?= e($shift['date'] . ' ' . $shift['key']) ?>"
     data-now="<?= e($shift['date'] . ' ' . $shift['key']) ?>"
     data-machine-url="<?= e(url('scanner/machine')) ?>"
     data-resin-url="<?= e(url('scanner/resin')) ?>"
     data-history-url="<?= e(url('scanner/history')) ?>"
     data-horn="<?= e(AppSettings::alertSound()['url']) ?>"><?php // the board's alert sound: different from plan and no plan (the user, 2026-11-26) ?>

  <?php // The Zebra design (the user, 2026-12-02): the date is in the header, the shift dropdown + History on one row,
        // numbered steps (2 shows locked until a machine is scanned), the scanned machine as a done row with Change. ?>
  <div class="scan-head">
    <h1 class="sr-only">Scanner</h1><?php // hidden on screen (the user, 2026-12-02), kept for screen readers ?>
    <p class="sr-only" id="shift_title"><?= e($shift['title']) ?></p><?php // the date is in the ☰ side sheet (2026-12-04); scanner.js still updates this line ?>
    <div class="scan-bar">
      <button class="btn btn-outline menu-btn" id="menu_btn" type="button" aria-haspopup="dialog" aria-controls="side_menu" aria-label="Menu"><svg <?= $svg ?>><path d="M4 6h16M4 12h16M4 18h16"/></svg><span class="menu-dot" id="menu_dot" aria-hidden="true"></span></button><?php // the header is gone on the Scanner (option A, 2026-12-04): name, Dashboard, Logout are here; the dot = Online ?>
      <div class="shift-pick scan-shift"><?php // Day or Night only, the date is automatic (the user, 2026-11-19); the server never takes a future shift ?>
        <select class="input" id="pick_key" aria-label="Shift"><option value="day"<?= $shift['key'] === 'day' ? ' selected' : '' ?>>Day shift</option><option value="night"<?= $shift['key'] === 'night' ? ' selected' : '' ?>>Night shift</option></select>
        <span class="badge badge-warning" id="past_shift" hidden>Past shift</span>
      </div>
      <button class="btn btn-outline scan-history-btn" id="history_btn" type="button" aria-haspopup="dialog"><svg <?= $svg ?>><path d="M12 8v4l2 2"/><path d="M3.05 11a9 9 0 1 1 .5 4M3 4v5h5"/></svg>History</button>
    </div>
  </div>

  <div class="scan-done"><?php // the scanned machine: "✓ Machine 4S3B" + Change ?>
    <div class="scan-chips" id="scan_chips" aria-label="Done steps"></div>
    <button class="btn btn-outline btn-sm" id="change_machine" type="button" hidden>Change</button>
  </div>
  <div class="run-queue" id="machine_runs" aria-label="Runs of the machine"></div>

  <section class="step-card" id="step-machine" data-state="active" aria-labelledby="machine-title">
    <div class="step-head"><span class="step-num" aria-hidden="true">1</span><h2 class="step-title" id="machine-title">Scan the machine</h2></div>
    <label class="sr-only" for="machine_input">Machine QR</label><?php // on screen: no label, no help line (the user 2026-12-04: "tanggalin mo na yan"); kept for screen readers ?>
    <div class="input-group">
      <svg <?= $svg ?>><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 12h10"/></svg>
      <input class="input input-xl" id="machine_input" type="text" inputmode="none" autofocus
             autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false"
             placeholder="Scan the machine QR">
      <?= $kbd('machine_input') ?>
    </div>
  </section>


  <section class="step-card" id="step-resin" data-state="locked" aria-labelledby="resin-title">
    <div class="step-head"><span class="step-num" aria-hidden="true">2</span><h2 class="step-title" id="resin-title">Scan the material</h2><svg class="step-lock" <?= $svg ?>><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></div>
    <p class="text-sm text-muted" id="resin_part"></p>
    <label class="sr-only" for="resin_input">Material QR</label>
    <div class="input-group">
      <svg <?= $svg ?>><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 12h10"/></svg>
      <input class="input input-xl" id="resin_input" type="text" inputmode="none" disabled
             autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false"
             placeholder="Scan the material QR">
      <?= $kbd('resin_input') ?>
    </div>
  </section>

  <div class="scan-result" id="scan_result" role="alert" hidden>
    <span class="result-mark" id="result_mark" aria-hidden="true"></span>
    <strong class="result-title" id="result_title"></strong>
    <span class="result-sub" id="result_sub"></span>
    <div class="result-cmp" id="result_cmp" hidden></div>
    <p class="result-stock" id="result_stock" role="alert" hidden><b></b><span></span></p><?php // not enough stock of that form: loaded and deducted anyway (option A, the user 2026-12-04) ?>
  </div>

  <div class="scan-actions">
    <button class="btn btn-lg" id="next_btn" type="button" hidden>Scan next machine</button>
  </div>

  <dialog class="scan-sheet" id="history_dialog" aria-labelledby="history_title"><?php // a bottom sheet on the phone (the user, 2026-12-02) ?>
    <div class="scan-sheet-head">
      <h2 class="scan-sheet-title" id="history_title">History</h2>
      <span class="text-sm text-muted" id="history_shift"></span>
      <button class="btn btn-ghost btn-sm" id="history_close" type="button" aria-label="Close"><svg <?= $svg ?>><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    </div>
    <p class="text-sm text-muted">The scans of this machine this shift, newest first.</p>
    <ul class="scan-history" id="history_list"></ul>
  </dialog>

  <dialog class="noplan-modal" id="noplan_dialog" role="alertdialog" aria-labelledby="noplan_title" aria-describedby="noplan_text"><?php // a machine with no plan: modal + horn (option A, the user 2026-12-03) ?>
    <div class="noplan-icon" aria-hidden="true">!</div>
    <h2 class="noplan-title" id="noplan_title">No plan</h2>
    <p class="noplan-text" id="noplan_text">Do not scan material. Ask the planner to add the plan.</p>
    <button class="btn btn-lg noplan-ok" id="noplan_ok" type="button">OK, scan another machine</button>
  </dialog>
</div>
