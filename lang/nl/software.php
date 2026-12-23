<?php

declare(strict_types=1);

return [
    'title' => 'Serversoftware',
    'now' => 'Nu: :software',
    'change' => 'Software wijzigen',
    'change_to' => 'Wijzigen naar :software',
    'change_help' => 'Andere software, een andere Minecraft-versie of een ander modpack.',
    'steps' => [
        'choose' => 'Kiezen',
        'backup' => 'Back-up',
        'confirm' => 'Bevestigen',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Plugins',
        'mods' => 'Mods',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Software',
    'egg_help' => 'Alleen software die op dit paneel staat. Een admin voegt meer toe onder Admin › Eggs.',
    'version' => 'Minecraft-versie',
    'pack' => 'Modpack',
    'pack_help' => 'Het id van het pack, of de link naar de pagina ervan.',
    'pack_version' => 'Versie',
    'pack_newest' => 'Nieuwste versie',
    'confirm' => 'Typ :name om te bevestigen',
    'warning' => 'Andere software installeren herinstalleert de server. Je werelden en bestanden blijven, maar plugins of mods passen misschien niet bij de nieuwe software. Er is een geslaagde back-up van de laatste 30 minuten nodig en de server moet gestopt zijn.',
    'wrong_name' => 'Typ de servernaam precies over.',
    'installing' => 'De nieuwe software wordt geïnstalleerd.',
    'failed' => 'De software kon niet worden gewisseld. De oude instellingen staan terug.',
    'blocked' => [
        'installing' => 'Wacht tot de server klaar is met installeren.',
        'running' => 'Stop eerst de server.',
        'backup' => 'Maak eerst een back-up: er is een geslaagde back-up van de laatste 30 minuten nodig.',
    ],
    'invalid' => [
        'egg' => 'Deze software staat niet meer op het paneel. Kies een andere.',
        'version' => 'Kies een Minecraft-versie.',
        'pack' => 'Typ het id van het pack of de link naar de pagina ervan.',
        'pack_version' => 'Typ het id van het pack of de link naar de pagina ervan.',
    ],
    'backup_name' => 'Serversoftware',
    'backup' => [
        'ok' => 'Er is een geslaagde back-up van de laatste 30 minuten.',
        'create' => 'Back-up maken',
        'running' => 'Er wordt een back-up gemaakt. Installeren kan als die klaar is.',
        'started' => 'Back-up gestart. Dit kan een paar minuten duren.',
        'failed' => 'De back-up kon niet starten.',
    ],
];
