<?php

declare(strict_types=1);

return [
    'title' => 'Server-Software',
    'now' => 'Jetzt: :software',
    'change' => 'Software ändern',
    'change_to' => 'Zu :software wechseln',
    'change_help' => 'Andere Software, eine andere Minecraft-Version oder ein anderes Modpack.',
    'steps' => [
        'choose' => 'Auswählen',
        'backup' => 'Backup',
        'confirm' => 'Bestätigen',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Plugins',
        'mods' => 'Mods',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Software',
    'egg_help' => 'Nur Software, die auf diesem Panel ist. Ein Admin fügt mehr unter Admin › Eggs hinzu.',
    'version' => 'Minecraft-Version',
    'pack' => 'Modpack',
    'pack_help' => 'Die ID des Packs oder der Link zu seiner Seite.',
    'pack_version' => 'Version',
    'pack_newest' => 'Neueste Version',
    'confirm' => 'Zum Bestätigen :name eingeben',
    'warning' => 'Andere Software zu installieren installiert den Server neu. Welten und Dateien bleiben, aber Plugins oder Mods passen vielleicht nicht zur neuen Software. Nötig sind ein erfolgreiches Backup der letzten 30 Minuten und ein gestoppter Server.',
    'wrong_name' => 'Gib den Servernamen genau ein.',
    'installing' => 'Die neue Software wird installiert.',
    'failed' => 'Die Software konnte nicht gewechselt werden. Die alten Einstellungen sind wiederhergestellt.',
    'blocked' => [
        'installing' => 'Warte, bis die Installation des Servers fertig ist.',
        'running' => 'Stoppe zuerst den Server.',
        'backup' => 'Erstelle zuerst ein Backup: nötig ist ein erfolgreiches Backup der letzten 30 Minuten.',
    ],
    'invalid' => [
        'egg' => 'Diese Software ist nicht mehr auf dem Panel. Wähle eine andere.',
        'version' => 'Wähle eine Minecraft-Version.',
        'pack' => 'Gib die ID des Packs oder den Link zu seiner Seite ein.',
        'pack_version' => 'Gib die ID des Packs oder den Link zu seiner Seite ein.',
    ],
    'backup_name' => 'Server-Software',
    'backup' => [
        'ok' => 'Ein erfolgreiches Backup der letzten 30 Minuten ist vorhanden.',
        'create' => 'Backup erstellen',
        'running' => 'Ein Backup wird erstellt. Danach kannst du installieren.',
        'started' => 'Backup gestartet. Das kann ein paar Minuten dauern.',
        'failed' => 'Das Backup konnte nicht starten.',
    ],
];
