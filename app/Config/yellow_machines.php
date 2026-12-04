<?php

declare(strict_types=1);

// Machines whose code cell is BLACK ON YELLOW in the planner's Excel; every other machine is white on black.
// It is a fixed property of the machine, not of the day's plan (the user said so, 2026-11-16). Read from Book1.xlsx
// (sheet "11.11 DUMMY") on 2026-11-16. Compared without case, because the Excel spells some codes differently
// (`7AS5IA`). Used only by PlanExcel.
return [
    // Line 1
    '2S3B', '3S3B', '4S3B', '5S3B', '7S3B', '6AS5iB', '1S5A', '2S5A', '2S5B', '4A5A', '4S10B',
    // Line 2
    '1S75D', '1SE5EV', '1SE5DU', '2AS5iA', '5AS5iA', '6AS5iA', '7AS5iA', '3S5B',
    // Line 3
    '9AS18iA', '11AS18iA', '4AS15iA', '13AS18iA', '14AS18iA', '18AS18iA',
    // Line 4
    '1T18S', '1SE18EV', '2AS18iA', '1AS18iA', '3AS18iA', '4AS18iA', '5AS18iA', '6AS18iA', '7AS18iA', '1AS15iA',
    '2AS15iA', '3AS15iA', '8AS18iA', '2AS10iB', '7AS5iB',
    // Line 5
    '1A15A', '3A15A', '1A15C', '2S10A', '1S10A', '1S10B', '3S10B', '2S10D', '1S13D', '2S13D',
    // Line 6
    '24AS18iA', '2AS18iB', '4AS10iA', '22AS18iA', '20AS18iA',
    // Line 7
    '7AS10iA', '1AS10iB', '3AS5iB', '2AS5iB', '1AS5iB', '12AS5iA', '13AS5iA', '4AS5iB', '5AS5iB',
];
