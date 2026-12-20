<?php

return [
    'off' => [
        'message' => '此服务器的备份已关闭（备份上限为 0），因此无法创建备份。',
        'other' => '请让管理员为此服务器开启备份。',
    ],
    'full' => [
        'message' => '此服务器的备份已满（:used / :limit）。',
        'other' => '请在“备份”中删除旧备份，或请管理员增加上限。',
    ],
    'allow' => '允许 1 个备份',
    'allow_more' => '再允许 1 个备份',
    'allow_make' => '允许 1 个备份并创建',
    'allow_more_make' => '再允许 1 个备份并创建',
    'allowed' => '此服务器现在可以保留 :limit 个备份。',
];
