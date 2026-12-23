<?php

declare(strict_types=1);

return [
    'title' => '서버 소프트웨어',
    'now' => '현재: :software',
    'change' => '소프트웨어 변경',
    'change_to' => ':software(으)로 변경',
    'change_help' => '다른 소프트웨어, 다른 Minecraft 버전 또는 다른 모드팩.',
    'steps' => [
        'choose' => '선택',
        'backup' => '백업',
        'confirm' => '확인',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => '플러그인',
        'mods' => '모드',
        'modpack' => '모드팩',
    ],
    'egg' => '소프트웨어',
    'egg_help' => '이 패널에 있는 소프트웨어만 표시됩니다. 관리자는 Admin › Eggs에서 추가할 수 있습니다.',
    'version' => 'Minecraft 버전',
    'pack' => '모드팩',
    'pack_help' => '팩의 ID 또는 페이지 링크.',
    'pack_version' => '버전',
    'pack_newest' => '최신 버전',
    'confirm' => '확인하려면 :name 입력',
    'warning' => '다른 소프트웨어를 설치하면 서버가 다시 설치됩니다. 월드와 파일은 남지만 플러그인이나 모드가 새 소프트웨어와 맞지 않을 수 있습니다. 최근 30분 안의 성공한 백업이 필요하고 서버가 중지되어 있어야 합니다.',
    'wrong_name' => '서버 이름을 정확히 입력하세요.',
    'installing' => '새 소프트웨어를 설치하는 중입니다.',
    'failed' => '소프트웨어를 바꾸지 못했습니다. 이전 설정으로 돌아갔습니다.',
    'blocked' => [
        'installing' => '서버 설치가 끝날 때까지 기다리세요.',
        'running' => '먼저 서버를 중지하세요.',
        'backup' => '먼저 백업하세요. 최근 30분 안의 성공한 백업이 필요합니다.',
    ],
    'invalid' => [
        'egg' => '이 소프트웨어는 더 이상 패널에 없습니다. 다른 것을 선택하세요.',
        'version' => 'Minecraft 버전을 선택하세요.',
        'pack' => '팩의 ID 또는 페이지 링크를 입력하세요.',
        'pack_version' => '팩의 ID 또는 페이지 링크를 입력하세요.',
    ],
    'backup_name' => '서버 소프트웨어',
    'backup' => [
        'ok' => '최근 30분 이내의 성공한 백업이 있습니다.',
        'create' => '백업 만들기',
        'running' => '백업을 만드는 중입니다. 끝나면 설치할 수 있습니다.',
        'started' => '백업을 시작했습니다. 몇 분 걸릴 수 있습니다.',
        'failed' => '백업을 시작할 수 없습니다.',
    ],
];
