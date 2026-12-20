<?php

return [
    'off' => [
        'message' => 'Backups are off for this server (its backup limit is 0), so no backup can be made.',
        'other' => 'Ask an administrator to turn on backups for this server.',
    ],
    'full' => [
        'message' => 'The backups of this server are full (:used of :limit).',
        'other' => 'Delete an old backup under Backups, or ask an administrator for more.',
    ],
    'allow' => 'Allow 1 backup',
    'allow_more' => 'Allow 1 more backup',
    'allow_make' => 'Allow 1 backup and make it',
    'allow_more_make' => 'Allow 1 more backup and make it',
    'allowed' => 'This server may now keep :limit backups.',
];
