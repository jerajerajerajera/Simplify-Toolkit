<?php

declare(strict_types=1);

return [
    'title' => 'Software do servidor',
    'now' => 'Agora: :software',
    'change' => 'Trocar software',
    'change_to' => 'Mudar para :software',
    'change_help' => 'Outro software, outra versão do Minecraft ou outro modpack.',
    'steps' => [
        'choose' => 'Escolher',
        'backup' => 'Backup',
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
    'pack_help' => 'O id do pack ou o link para a página dele.',
    'pack_version' => 'Versão',
    'pack_newest' => 'Versão mais recente',
    'confirm' => 'Digite :name para confirmar',
    'warning' => 'Instalar outro software reinstala o servidor. Seus mundos e arquivos ficam, mas plugins ou mods podem não funcionar no novo software. É preciso um backup bem-sucedido dos últimos 30 minutos e o servidor parado.',
    'wrong_name' => 'Digite o nome exato do servidor.',
    'installing' => 'O novo software está sendo instalado.',
    'failed' => 'Não foi possível trocar o software. As configurações antigas voltaram.',
    'blocked' => [
        'installing' => 'Espere o servidor terminar a instalação.',
        'running' => 'Pare o servidor primeiro.',
        'backup' => 'Faça um backup primeiro: é preciso um backup bem-sucedido dos últimos 30 minutos.',
    ],
    'invalid' => [
        'egg' => 'Este software não está mais no painel. Escolha outro.',
        'version' => 'Escolha uma versão do Minecraft.',
        'pack' => 'Digite o id do pack ou o link para a página dele.',
        'pack_version' => 'Digite o id do pack ou o link para a página dele.',
    ],
    'backup_name' => 'Software do servidor',
    'backup' => [
        'ok' => 'Existe um backup bem-sucedido dos últimos 30 minutos.',
        'create' => 'Criar backup',
        'running' => 'Um backup está sendo feito. Você pode instalar quando terminar.',
        'started' => 'Backup iniciado. Pode levar alguns minutos.',
        'failed' => 'Não foi possível iniciar o backup.',
    ],
];
