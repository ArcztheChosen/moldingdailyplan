<?php

declare(strict_types=1);

// The system name lives only here; change it here and every page follows.
return [
    'name'    => 'Molding Daily Plan',
    'tagline' => 'Daily Plan and Material Check', // under the login title (the user, 2026-11-20; it was "Planning & Monitoring")
    'company' => 'TRC INC',
    'brand'   => 'TRC', // the short company name, for the footer: "TRC Molding Daily Plan - JM"
    'credit'  => 'JM', // who made it, for the footer: "Developed by JM"
    'scanner_name' => 'Machine Board', // the header title of the Scanner page only; the system is Molding Daily Plan (the user, 2026-11-19)
    // the signature under every alert email (the user 2026-12-10: the same as their Gmail one, "para mabuksan ng mga boss"), next to the TRC logo
    'mail_signature' => ['IT Staff', 'Philippines TRC Inc.', 'Lima Technology Center, Lipa City', '(043) 981-0230/31'],
    // the TRC logo next to the signature, LINKED (a public https address the user gave, 2026-12-10): packed inside the email
    // Gmail showed it as a "noname" attachment. Empty = no logo.
    'mail_logo' => 'https://lh7-rt.googleusercontent.com/docsz/AD_4nXfta9m8dEM8ft79fWkiKyHaU4QNwP4TEDc1PhPLrS7z0Nar9cK0XnlQNdmLAvLIprcZU_vTYvsxhrXwZPnS2wVg9-CHcr8ty37qjguCH9zHCg0OHHtFsIJ2xdP_-f1lRrBj6NNNaV1mT7SLzOUyHHWyGtvH?key=tL2LOpdvHGfr7vIIzOYeXg',
    // the Gmail icon under the signature, LINKED like the logo; a click opens a new message to the sender (mailto: Gmail
    // opens its compose popup). Empty = no icon (the user 2026-12-10)
    'mail_icon' => 'https://lh7-rt.googleusercontent.com/docsz/AD_4nXc4MU2Wy3qlyjbC2dk8LThy2Wliu0hEFpBUTc0sZi1xpvXl8tXrQwxFtpeufYEnQ17_IWoKDirIjlmU6hRx6ieY-6KZl6EcEm6JYwIZhZ-3H7pGE7Gx2wNH6QdX7Hc-Uc8tnfx_lcbFeMOxhjZ0GIlHVgHT?key=tL2LOpdvHGfr7vIIzOYeXg',
    'planner_name' => 'Molding Daily Plan', // the header title of the Plan pages (plan, machine, notes); the system is Molding Daily Plan (the user, 2026-11-20)
];
