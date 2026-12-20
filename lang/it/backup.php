<?php

return [
    'off' => [
        'message' => 'I backup sono disattivati per questo server (il suo limite è 0), quindi non si può fare un backup.',
        'other' => 'Chiedi a un amministratore di attivare i backup per questo server.',
    ],
    'full' => [
        'message' => 'I backup di questo server sono pieni (:used di :limit).',
        'other' => 'Elimina un vecchio backup in Backup, o chiedine altri a un amministratore.',
    ],
    'allow' => 'Consenti 1 backup',
    'allow_more' => 'Consenti 1 backup in più',
    'allow_make' => 'Consenti 1 backup e crealo',
    'allow_more_make' => 'Consenti 1 backup in più e crealo',
    'allowed' => 'Questo server ora può tenere :limit backup.',
];
