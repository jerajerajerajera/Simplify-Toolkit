<?php

return [
    'off' => [
        'message' => 'Backups er slået fra for denne server (backupgrænsen er 0), så der kan ikke laves en backup.',
        'other' => 'Bed en administrator om at slå backups til for denne server.',
    ],
    'full' => [
        'message' => 'Denne servers backups er fulde (:used af :limit).',
        'other' => 'Slet en gammel backup under Backups, eller bed en administrator om flere.',
    ],
    'allow' => 'Tillad 1 backup',
    'allow_more' => 'Tillad 1 backup mere',
    'allow_make' => 'Tillad 1 backup og lav den',
    'allow_more_make' => 'Tillad 1 backup mere og lav den',
    'allowed' => 'Denne server må nu gemme :limit backups.',
];
