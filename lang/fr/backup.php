<?php

return [
    'off' => [
        'message' => 'Les sauvegardes sont désactivées pour ce serveur (sa limite est 0), aucune sauvegarde ne peut donc être créée.',
        'other' => 'Demandez à un administrateur d’activer les sauvegardes pour ce serveur.',
    ],
    'full' => [
        'message' => 'Les sauvegardes de ce serveur sont pleines (:used sur :limit).',
        'other' => 'Supprimez une ancienne sauvegarde dans Sauvegardes, ou demandez-en plus à un administrateur.',
    ],
    'allow' => 'Autoriser 1 sauvegarde',
    'allow_more' => 'Autoriser 1 sauvegarde de plus',
    'allow_make' => 'Autoriser 1 sauvegarde et la créer',
    'allow_more_make' => 'Autoriser 1 sauvegarde de plus et la créer',
    'allowed' => 'Ce serveur peut maintenant garder :limit sauvegardes.',
];
