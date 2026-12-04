<?php

declare(strict_types=1);

// The alert sounds of /board, picked in Settings -> General "Alert sound" (the user's picks, 2026-11-23: R, K, L and J).
// key => name and the file in public/assets/sounds/ (built by hand from tones, nothing downloaded). The first is the default.
return [
    'horn'     => ['name' => 'Factory horn',   'file' => 'alert-horn.wav'],     // J, 2 short blasts
    'intruder' => ['name' => 'Intruder alarm', 'file' => 'alert-intruder.wav'], // R, fast high wee-woo x6
    'red'      => ['name' => 'Red alert',      'file' => 'alert-red.wav'],      // K, rising whoop x3
    'klaxon'   => ['name' => 'Klaxon',         'file' => 'alert-klaxon.wav'],   // L, aah-ooo-gah x2
];
