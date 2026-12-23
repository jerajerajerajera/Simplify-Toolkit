<?php

declare(strict_types=1);

return [
    'title' => 'Software do servidor',
    'now' => 'Agora: :software',
    'change' => 'Mudar software',
    'change_to' => 'Mudar para :software',
    'change_help' => 'Outro software, outra versão do Minecraft ou outro modpack.',
    'steps' => [
        'choose' => 'Escolher',
        'backup' => 'Cópia de segurança',
        'confirm' => 'Confirmar',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Plugins',
        'mods' => 'Mods',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Software',
    'egg_help' => 'Apenas software que está neste painel. Um admin adiciona mais em Admin › Eggs.',
    'version' => 'Versão do Minecraft',
    'pack' => 'Modpack',
    'pack_help' => 'O id do pack ou a ligação para a sua página.',
    'pack_version' => 'Versão',
    'pack_newest' => 'Versão mais recente',
    'confirm' => 'Escreva :name para confirmar',
    'warning' => 'Instalar outro software reinstala o servidor. Os mundos e ficheiros ficam, mas plugins ou mods podem não servir no novo software. É preciso uma cópia de segurança bem-sucedida dos últimos 30 minutos e o servidor parado.',
    'wrong_name' => 'Escreva o nome exato do servidor.',
    'installing' => 'O novo software está a ser instalado.',
    'failed' => 'Não foi possível trocar o software. As definições antigas foram repostas.',
    'blocked' => [
        'installing' => 'Aguarde até o servidor terminar a instalação.',
        'running' => 'Pare primeiro o servidor.',
        'backup' => 'Faça primeiro uma cópia de segurança: é precisa uma bem-sucedida dos últimos 30 minutos.',
    ],
    'invalid' => [
        'egg' => 'Este software já não está no painel. Escolha outro.',
        'version' => 'Escolha uma versão do Minecraft.',
        'pack' => 'Escreva o id do pack ou a ligação para a sua página.',
        'pack_version' => 'Escreva o id do pack ou a ligação para a sua página.',
    ],
    'backup_name' => 'Software do servidor',
    'backup' => [
        'ok' => 'Existe uma cópia de segurança bem-sucedida dos últimos 30 minutos.',
        'create' => 'Criar cópia de segurança',
        'running' => 'Está a ser feita uma cópia de segurança. Pode instalar quando terminar.',
        'started' => 'Cópia de segurança iniciada. Pode demorar alguns minutos.',
        'failed' => 'Não foi possível iniciar a cópia de segurança.',
    ],
];
