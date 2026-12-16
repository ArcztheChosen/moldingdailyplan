<?php

declare(strict_types=1);

// The cause and status texts of the Record (047). No database: php tests/mismatch_cause_check.php
require __DIR__ . '/../app/Services/MismatchRecord.php';

$ok = fn (bool $c, string $what) => $c || exit("FAIL: $what\n");
$ok(MismatchRecord::causeText(['cause' => 'Wrong sack', 'cause_note' => null]) === 'Wrong sack', 'cause alone');
$ok(MismatchRecord::causeText(['cause' => 'Wrong sack', 'cause_note' => 'swapped']) === 'Wrong sack · swapped', 'cause and note');
$ok(MismatchRecord::causeText(['cause' => 'Other', 'cause_note' => 'dryer emptied']) === 'dryer emptied', 'Other shows what was typed');
$ok(MismatchRecord::causeText([]) === '', 'before 047');
$ok(MismatchRecord::statusLabel(['fixed_at' => null, 'fixed_by' => null]) === 'Open', 'open');
$ok(MismatchRecord::statusLabel(['fixed_at' => 'x', 'fixed_by' => 'Ana']) === 'Plan changed', 'an editor');
$ok(MismatchRecord::statusLabel(['fixed_at' => 'x', 'fixed_by' => null]) === 'Fixed', 'no editor');
echo "OK\n";
