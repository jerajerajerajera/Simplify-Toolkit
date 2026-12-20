<?php

return [
    'off' => [
        'message' => 'Backups sind für diesen Server aus (sein Backup-Limit ist 0), daher kann kein Backup erstellt werden.',
        'other' => 'Bitte einen Administrator, Backups für diesen Server einzuschalten.',
    ],
    'full' => [
        'message' => 'Die Backups dieses Servers sind voll (:used von :limit).',
        'other' => 'Lösche ein altes Backup unter Backups oder bitte einen Administrator um mehr.',
    ],
    'allow' => '1 Backup erlauben',
    'allow_more' => '1 weiteres Backup erlauben',
    'allow_make' => '1 Backup erlauben und erstellen',
    'allow_more_make' => '1 weiteres Backup erlauben und erstellen',
    'allowed' => 'Dieser Server darf jetzt :limit Backups behalten.',
];
