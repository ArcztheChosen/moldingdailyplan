<?php

declare(strict_types=1);

// The 12 machine statuses of the planner's Excel (the colored machine header). The planner sets one per machine per
// day; the key is what the database stores. Names and colors are copied from the Excel legend. CONTINUOUS RUNNING and
// CRITICAL are both white in the Excel, so only the name tells them apart.
return [
    'ns_production'             => ['name' => 'NS PRODUCTION',                     'color' => '#A6A6A6'],
    'ds_conversion'             => ['name' => 'D.S. CONVERSION',                   'color' => '#92D050'],
    'advance_conversion'        => ['name' => 'ADVANCE CONVERSION',                'color' => '#FFE699'],
    'ok_after_conversion'       => ['name' => 'OK AFTER CONVERSION AND RUNNING',   'color' => '#FF9966'],
    'continuous_running'        => ['name' => 'CONTINUOUS RUNNING',                'color' => '#FFFFFF'],
    'four_m'                    => ['name' => '4M',                                'color' => '#FFFF00'],
    'no_production'             => ['name' => 'NO PRODUCTION',                     'color' => '#00B0F0'],
    'ns_conversion'             => ['name' => 'N.S. CONVERSION',                   'color' => '#FF66FF'],
    'ok_after_conversion_wait'  => ['name' => 'OK AFTER CONVERSION, WAITING FOR MP', 'color' => '#FF0000'],
    'check_mix_lot'             => ['name' => 'PLEASE CHECK MIX LOT MONITORING',   'color' => '#FF9999'],
    'critical'                  => ['name' => 'CRITICAL',                          'color' => '#FFFFFF'],
    'trial'                     => ['name' => 'TRIAL',                             'color' => '#FF9900'],
];
