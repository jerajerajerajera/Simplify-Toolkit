<?php

declare(strict_types=1);

return [
    'title' => 'Serversoftware',
    'now' => 'Nu: :software',
    'change' => 'Skift software',
    'change_to' => 'Skift til :software',
    'change_help' => 'Anden software, en anden Minecraft-version eller en anden modpack.',
    'steps' => [
        'choose' => 'Vælg',
        'backup' => 'Backup',
        'confirm' => 'Bekræft',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Plugins',
        'mods' => 'Mods',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Software',
    'egg_help' => 'Kun software, der er på dette panel. En admin tilføjer mere under Admin › Eggs.',
    'version' => 'Minecraft-version',
    'pack' => 'Modpack',
    'pack_help' => 'Packets id eller linket til dets side.',
    'pack_version' => 'Version',
    'pack_newest' => 'Nyeste version',
    'confirm' => 'Skriv :name for at bekræfte',
    'warning' => 'Installation af anden software geninstallerer serveren. Verdener og filer bliver, men plugins eller mods passer måske ikke til den nye software. Der kræves en vellykket backup fra de sidste 30 minutter, og serveren skal være stoppet.',
    'wrong_name' => 'Skriv servernavnet præcist.',
    'installing' => 'Den nye software installeres.',
    'failed' => 'Softwaren kunne ikke skiftes. De gamle indstillinger er tilbage.',
    'blocked' => [
        'installing' => 'Vent, til serveren er færdig med at installere.',
        'running' => 'Stop serveren først.',
        'backup' => 'Lav først en backup: der kræves en vellykket backup fra de sidste 30 minutter.',
    ],
    'invalid' => [
        'egg' => 'Denne software er ikke længere på panelet. Vælg en anden.',
        'version' => 'Vælg en Minecraft-version.',
        'pack' => 'Skriv packets id eller linket til dets side.',
        'pack_version' => 'Skriv packets id eller linket til dets side.',
    ],
    'backup_name' => 'Serversoftware',
    'backup' => [
        'ok' => 'Der er en vellykket backup fra de sidste 30 minutter.',
        'create' => 'Lav backup',
        'running' => 'Der laves en backup. Du kan installere, når den er færdig.',
        'started' => 'Backup startet. Det kan tage et par minutter.',
        'failed' => 'Backuppen kunne ikke starte.',
    ],
];
