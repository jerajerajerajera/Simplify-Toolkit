<?php

return [
    'off' => [
        'message' => '此伺服器的備份已關閉（備份上限為 0），因此無法建立備份。',
        'other' => '請管理員為此伺服器開啟備份。',
    ],
    'full' => [
        'message' => '此伺服器的備份已滿（:used / :limit）。',
        'other' => '請在「備份」中刪除舊備份，或請管理員提高上限。',
    ],
    'allow' => '允許 1 個備份',
    'allow_more' => '再允許 1 個備份',
    'allow_make' => '允許 1 個備份並建立',
    'allow_more_make' => '再允許 1 個備份並建立',
    'allowed' => '此伺服器現在可以保留 :limit 個備份。',
];
