<?php

declare(strict_types=1);

// Output per line (/output): everything that is a choice, in one place. Where each column comes from: docs/features/output.md.
// A "prefix" is compared with the logged text in capitals with letters and digits only ("Mold cleaning / x" = MOLDCLEANINGX).
return [
    'shift_hours'     => 12,
    'or_target'       => 0.95, // the Excel's column climbs 0.95, 1.95 ...: a fill mistake
    'operator_target' => 0.85,

    // "Conversion on hours": the fixed machine list of the Excel's formula; any other machine = 0.
    'conversion_hours' => array_fill_keys(['1S3B', '2S3B', '3S3B', '4S3B', '5S3B', '6S3B', '7S3B', '1S3S', '6AS5IB', '1NEX5', '2NEX5', '1S5A', '2S5A', '1S5B', '2S5B', '3A5A', '4A5A'], 1.0)
        + ['4S10B' => 1.5, '2S10B' => 1.5],

    // daily_defect_logs.defect_status => the Excel's three NG columns. What matches nothing (BROKEN, BLOCKED HOLE,
    // DISPOSAL ...) counts as Process NG.
    'ng' => [
        'tech'    => ['TECH N.G', ['TECH']],
        'startup' => ['START UP N.G', ['START']],
        'process' => ['PROCESS N.G', ['PROCESS', 'PROD']],
    ],

    // downtime_logs.reason => the Excel's downtime columns, in its order: header => prefixes. No match = "Other": no column, only in the DOWNTIME total.
    'downtime' => [
        'Waiting for Packaging' => ['WAITINGFORPACKAGING', 'NOPACKAGING', 'NOAVAILABLEPACKAGING'],
        'Waiting on Rack' => ['WAITINGONRACK'],
        'No available tray' => ['NOAVAILABLETRAY'],
        'No available Shaft' => ['NOAVAILABLESHAFT'],
        'NO AVAILABLE RUBBER' => ['NOAVAILABLERUBBER', 'LACKOFRUBBER'],
        'NO AVAILABLE MANPOWER' => ['NOAVAILABLEMANPOWER'],
        'Material clogging' => ['MATERIALCLOGGING'],
        'No material' => ['NOMATERIAL', 'NOAVAILABLEMATERIAL', 'WAITINGFORMATERIAL'],
        'Dryer malfunction' => ['DRYERMALF', 'DYERMALF'],
        'WAITING FOR QC DIMENSION' => ['WAITINGFORQC'],
        'cycle time alarm' => ['CYCLETIME'],
        'Robot malfunction' => ['ROBOTMALF', 'ROBOTSENSORMALF'],
        'Waterless malfunction' => ['WATERLESS'],
        'Mold cleaning / mold maintenance' => ['MOLDCLEAN', 'HOURLYMOLDCLEANING', 'HOURLYCLEANING'],
        'Manifold check / clean' => ['MANIFOLD'],
        'Item / Runner stuck up' => ['ITEMRUNNERSTUCKUP', 'RUNNERSTUCKUP', 'ITEMSTUCKUP', 'STUCKUPITEM', 'STUCKUPOFITEM'],
        'SUDDEN MOLD OVERHAUL' => ['SUDDENMOLDOVERHAUL', 'MOLDOVERHAUL'],
        'MTC MALF.' => ['MTCMALF'],
        'Lubrication / grease' => ['LUBRICATION', 'GREASE'],
        'Temperature problem' => ['TEMPERATURE', 'HIGHTEMP'],
        'Servo alarm/System Error' => ['SERVO'],
        'Waterleak' => ['WATERLEAK'],
        'Front gate interrupt' => ['FRONTGATE', 'GATEINTER'],
        'Purging' => ['PURG'],
        'Repair/Replace Vacuum pad' => ['BROKENVACUUMPAD', 'REPLACEVACUUM', 'REPAIRVACUUM'],
        'Robot Set-up' => ['ROBOTSETUP', 'ROBOTRESETUP', 'RESETUPROBOT', 'ROBOTRESET'],
        'Mold Protect' => ['MOLDPROTECT'],
        'Unblocked Cavity' => ['UNBLOCKEDCAVITY', 'BLOCKEDCAVITY'],
        'Broken Tension Bolt' => ['BROKENTENSIONBOLT'],
        'Consecutive NG shots Alarm' => ['CONSECUTIVE', 'CONCECUTIVE'],
        'Trouble shooting' => ['TROUBLESHOOT'],
        'EXCESSIVE RESIDENCE TIME FOR MATERIAL' => ['EXCESSIVERESIDENCE'],
        'Yudo Adjustment' => ['YUDO'],
        'Plugged nozzle' => ['PLUGGEDNOZZLE'],
        'PANEL MALFUNCTION' => ['PANEL'],
        'INJECTION UNIT CLEANING' => ['INJECTIONUNITCLEAN'],
        'BROKEN PULLER BOLT' => ['BROKENPULLER'],
        'FIXING CRANE' => ['FIXINGCRANE'],
        'BROKEN BOLT OF SUB ARM' => ['BROKENBOLTOFSUBARM'],
        'Broken bolt CHUCK MALFUNCTION' => ['BROKENBOLT', 'CHUCKMALF'],
        'LOOSE CYLINDER ALIGNMENT' => ['LOOSECYLINDER'],
        'ADJUSTMENT' => ['ADJUST', 'ADJUSMENT', 'DIMENSIONADJUSTMENT'],
        'Ejector sensor malf.' => ['EJECTORSENSOR'],
        'FEED THROAT TEMP' => ['FEEDTHROAT'],
        'NOZZLE PROBLEM' => ['NOZZLEPROBLEM'],
        'GASBOOSTER MALFUNCTION' => ['GASBOOSTER', 'GABOOSTER'],
        'SENSOR ADJUSTMENT' => ['SENSORADJUST'],
        'CONVEYOR MALF.' => ['CONVEYORMALF'],
        'LACK OF MELT TEST' => ['LACKOFMELT'],
        'REPAIR WIRING' => ['REPAIRWIRING'],
        'Other' => [],
    ],
];
