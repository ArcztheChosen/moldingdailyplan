<?php

declare(strict_types=1);

// Values come from .env (see .env.example); the defaults match a fresh local XAMPP.
return [
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => (int) env('DB_PORT', '3306'),
    'name' => env('DB_NAME', 'moldingdailyplan'),
    'user' => env('DB_USER', 'root'),
    'pass' => env('DB_PASS', ''),
    // Database of the resin master (table masterlist; its id is the number on the sack QR) and part_resins (part code ->
    // resin id), read directly, never copied. molding_resin since 2026-11-27 (was trcsystem.molding_resin_masterlist, same ids);
    // a new key so an old DB_RESIN_SCHEMA=trcsystem in .env is ignored.
    'resin_schema' => env('DB_RESIN_DB', 'molding_resin'),
    // Database of the machines (table machines: id, line_id, code, sort_order, is_active); moved out of the app's database
    // by the user on 2026-11-27. production_lines stays in the app's database.
    'machines_schema' => env('DB_MACHINES_DB', 'molding_machines'),
    // Database of the part list (table molding_masterlist: partcode, partname, material), read directly, never copied.
    'parts_schema' => env('DB_PARTS_SCHEMA', 'production_monitoring'),
];
