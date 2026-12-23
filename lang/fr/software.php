<?php

declare(strict_types=1);

return [
    'title' => 'Logiciel du serveur',
    'now' => 'Actuel : :software',
    'change' => 'Changer de logiciel',
    'change_to' => 'Passer à :software',
    'change_help' => 'Un autre logiciel, une autre version de Minecraft ou un autre modpack.',
    'steps' => [
        'choose' => 'Choisir',
        'backup' => 'Sauvegarde',
        'confirm' => 'Confirmer',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Plugins',
        'mods' => 'Mods',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Logiciel',
    'egg_help' => 'Uniquement les logiciels présents sur ce panneau. Un admin en ajoute d\'autres dans Admin › Eggs.',
    'version' => 'Version de Minecraft',
    'pack' => 'Modpack',
    'pack_help' => 'L\'identifiant du pack, ou le lien vers sa page.',
    'pack_version' => 'Version',
    'pack_newest' => 'Version la plus récente',
    'confirm' => 'Tapez :name pour confirmer',
    'warning' => 'Installer un autre logiciel réinstalle le serveur. Vos mondes et fichiers restent, mais les plugins ou mods peuvent ne pas convenir au nouveau logiciel. Il faut une sauvegarde réussie des 30 dernières minutes et un serveur arrêté.',
    'wrong_name' => 'Tapez exactement le nom du serveur.',
    'installing' => 'Le nouveau logiciel est en cours d’installation.',
    'failed' => 'Le logiciel n’a pas pu être changé. Les anciens réglages sont rétablis.',
    'blocked' => [
        'installing' => 'Attendez la fin de l’installation du serveur.',
        'running' => 'Arrêtez d’abord le serveur.',
        'backup' => 'Faites d’abord une sauvegarde : il faut une sauvegarde réussie des 30 dernières minutes.',
    ],
    'invalid' => [
        'egg' => 'Ce logiciel n\'est plus sur le panneau. Choisissez-en un autre.',
        'version' => 'Choisissez une version de Minecraft.',
        'pack' => 'Saisissez l\'identifiant du pack ou le lien vers sa page.',
        'pack_version' => 'Saisissez l\'identifiant du pack ou le lien vers sa page.',
    ],
    'backup_name' => 'Logiciel du serveur',
    'backup' => [
        'ok' => 'Une sauvegarde réussie des 30 dernières minutes existe.',
        'create' => 'Créer une sauvegarde',
        'running' => 'Une sauvegarde est en cours. Vous pourrez installer ensuite.',
        'started' => 'Sauvegarde lancée. Cela peut prendre quelques minutes.',
        'failed' => 'La sauvegarde n\'a pas pu démarrer.',
    ],
];
