<?php

return [
    'off' => [
        'message' => 'Back-ups staan uit voor deze server (de back-uplimiet is 0), dus er kan geen back-up worden gemaakt.',
        'other' => 'Vraag een beheerder om back-ups voor deze server aan te zetten.',
    ],
    'full' => [
        'message' => 'De back-ups van deze server zijn vol (:used van :limit).',
        'other' => 'Verwijder een oude back-up onder Back-ups, of vraag een beheerder om meer.',
    ],
    'allow' => '1 back-up toestaan',
    'allow_more' => '1 back-up extra toestaan',
    'allow_make' => '1 back-up toestaan en maken',
    'allow_more_make' => '1 back-up extra toestaan en maken',
    'allowed' => 'Deze server mag nu :limit back-ups bewaren.',
];
