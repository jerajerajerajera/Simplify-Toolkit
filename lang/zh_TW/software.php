<?php

declare(strict_types=1);

return [
    'title' => '伺服器軟體',
    'now' => '目前：:software',
    'change' => '更換軟體',
    'change_to' => '更換為 :software',
    'change_help' => '其他軟體、其他 Minecraft 版本或其他模組包。',
    'steps' => [
        'choose' => '選擇',
        'backup' => '備份',
        'confirm' => '確認',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => '插件',
        'mods' => '模組',
        'modpack' => '模組包',
    ],
    'egg' => '軟體',
    'egg_help' => '僅顯示此面板上已有的軟體。管理員可在 Admin › Eggs 中新增更多。',
    'version' => 'Minecraft 版本',
    'pack' => '模組包',
    'pack_help' => '模組包的 ID 或其頁面連結。',
    'pack_version' => '版本',
    'pack_newest' => '最新版本',
    'confirm' => '輸入 :name 以確認',
    'warning' => '安裝其他軟體會重新安裝伺服器。世界和檔案會保留，但插件或模組可能不適用新軟體。需要最近 30 分鐘內一次成功的備份，且伺服器已停止。',
    'wrong_name' => '請準確輸入伺服器名稱。',
    'installing' => '正在安裝新軟體。',
    'failed' => '無法更換軟體。已還原原本的設定。',
    'blocked' => [
        'installing' => '請等候伺服器安裝完成。',
        'running' => '請先停止伺服器。',
        'backup' => '請先備份：需要最近 30 分鐘內一次成功的備份。',
    ],
    'invalid' => [
        'egg' => '此軟體已不在面板上。請選擇其他軟體。',
        'version' => '請選擇一個 Minecraft 版本。',
        'pack' => '請輸入模組包的 ID 或其頁面連結。',
        'pack_version' => '請輸入模組包的 ID 或其頁面連結。',
    ],
    'backup_name' => '伺服器軟體',
    'backup' => [
        'ok' => '已有最近 30 分鐘內的成功備份。',
        'create' => '建立備份',
        'running' => '正在建立備份。完成後即可安裝。',
        'started' => '備份已開始。可能需要幾分鐘。',
        'failed' => '備份無法開始。',
    ],
];
