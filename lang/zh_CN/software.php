<?php

declare(strict_types=1);

return [
    'title' => '服务器软件',
    'now' => '当前：:software',
    'change' => '更换软件',
    'change_to' => '更换为 :software',
    'change_help' => '其他软件、其他 Minecraft 版本或其他整合包。',
    'steps' => [
        'choose' => '选择',
        'backup' => '备份',
        'confirm' => '确认',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => '插件',
        'mods' => '模组',
        'modpack' => '整合包',
    ],
    'egg' => '软件',
    'egg_help' => '仅显示此面板上已有的软件。管理员可在 Admin › Eggs 中添加更多。',
    'version' => 'Minecraft 版本',
    'pack' => '整合包',
    'pack_help' => '整合包的 ID 或其页面链接。',
    'pack_version' => '版本',
    'pack_newest' => '最新版本',
    'confirm' => '输入 :name 以确认',
    'warning' => '安装其他软件会重新安装服务器。世界和文件会保留，但插件或模组可能不适合新软件。需要最近 30 分钟内一次成功的备份，并且服务器已停止。',
    'wrong_name' => '请准确输入服务器名称。',
    'installing' => '正在安装新软件。',
    'failed' => '无法更换软件。已恢复原来的设置。',
    'blocked' => [
        'installing' => '请等待服务器安装完成。',
        'running' => '请先停止服务器。',
        'backup' => '请先备份：需要最近 30 分钟内一次成功的备份。',
    ],
    'invalid' => [
        'egg' => '此软件已不在面板上。请选择其他软件。',
        'version' => '请选择一个 Minecraft 版本。',
        'pack' => '请输入整合包的 ID 或其页面链接。',
        'pack_version' => '请输入整合包的 ID 或其页面链接。',
    ],
    'backup_name' => '服务器软件',
    'backup' => [
        'ok' => '已有最近 30 分钟内的成功备份。',
        'create' => '创建备份',
        'running' => '正在创建备份。完成后即可安装。',
        'started' => '备份已开始。可能需要几分钟。',
        'failed' => '备份无法开始。',
    ],
];
