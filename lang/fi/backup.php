<?php

return [
    'off' => [
        'message' => 'Varmuuskopiot ovat pois päältä tällä palvelimella (raja on 0), joten varmuuskopiota ei voi tehdä.',
        'other' => 'Pyydä ylläpitäjää ottamaan varmuuskopiot käyttöön tällä palvelimella.',
    ],
    'full' => [
        'message' => 'Tämän palvelimen varmuuskopiot ovat täynnä (:used / :limit).',
        'other' => 'Poista vanha varmuuskopio kohdasta Varmuuskopiot tai pyydä ylläpitäjältä lisää.',
    ],
    'allow' => 'Salli 1 varmuuskopio',
    'allow_more' => 'Salli 1 varmuuskopio lisää',
    'allow_make' => 'Salli 1 varmuuskopio ja tee se',
    'allow_more_make' => 'Salli 1 varmuuskopio lisää ja tee se',
    'allowed' => 'Tämä palvelin voi nyt säilyttää :limit varmuuskopiota.',
];
