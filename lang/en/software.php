<?php

declare(strict_types=1);

return [
    'title' => 'Server software',
    'now' => 'Now: :software',
    'change' => 'Change software',
    'change_to' => 'Change to :software',
    'change_help' => 'Other software, another Minecraft version or another modpack.',
    'steps' => [
        'choose' => 'Choose',
        'backup' => 'Backup',
        'confirm' => 'Confirm',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Plugins',
        'mods' => 'Mods',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Software',
    'egg_help' => 'Only software that is on this panel. An admin adds more under Admin › Eggs.',
    'version' => 'Minecraft version',
    'pack' => 'Modpack',
    'pack_help' => 'The pack\'s id, or the link to its page.',
    'pack_version' => 'Version',
    'pack_newest' => 'Newest version',
    'confirm' => 'Type :name to confirm',
    'warning' => 'Installing other software reinstalls the server. Your worlds and files stay, but plugins or mods may not fit the new software. A successful backup from the last 30 minutes is needed, and the server must be stopped.',
    'wrong_name' => 'Type the exact server name.',
    'installing' => 'The new software is being installed.',
    'failed' => 'The software could not be changed. The old settings are back.',
    'blocked' => [
        'installing' => 'Wait until the server has finished installing.',
        'running' => 'Stop the server first.',
        'backup' => 'Make a backup first: a successful backup from the last 30 minutes is needed.',
    ],
    'invalid' => [
        'egg' => 'This software is not on the panel any more. Choose another.',
        'version' => 'Choose a Minecraft version.',
        'pack' => 'Type the pack\'s id or the link to its page.',
        'pack_version' => 'Type the pack\'s id or the link to its page.',
    ],
    'backup_name' => 'Server software',
    'backup' => [
        'ok' => 'A successful backup from the last 30 minutes is there.',
        'create' => 'Create backup',
        'running' => 'A backup is being made. You can install when it is done.',
        'started' => 'Backup started. This can take a few minutes.',
        'failed' => 'The backup could not start.',
    ],
];
