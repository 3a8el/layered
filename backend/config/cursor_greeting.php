<?php

/* The "cursor shake" hello in the admin dashboard: when one of the two of
   them logs in, the other's Figma-style cursor pops in and shakes next to
   their mouse, the way they greet each other in Figma. Once per browser
   session.

   Keyed by admin account id (no emails here: this repo is public).
   'from' is the name on the cursor that greets that admin. */
return [
    'admins' => [
        // Mohammad's accounts: greeted by Yara
        1 => ['from' => 'Yara', 'color' => '#F48486'],
        3 => ['from' => 'Yara', 'color' => '#F48486'],
        // Yara's accounts: greeted by Mohammad
        2 => ['from' => 'Mohammad', 'color' => '#6E142A'],
        4 => ['from' => 'Mohammad', 'color' => '#6E142A'],
    ],
];
