<?php

declare(strict_types=1);

return [
    'title' => 'Софтвер сервера',
    'now' => 'Сада: :software',
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Плагинови',
        'mods' => 'Модови',
        'modpack' => 'Модпак',
    ],
    'egg' => 'Софтвер',
    'egg_help' => 'Само софтвер који је на овом панелу. Админ додаје још у Admin › Eggs.',
    'version' => 'Верзија Minecraft-а',
    'pack' => 'Модпак',
    'pack_help' => 'ID пакета или линк до његове странице.',
    'pack_version' => 'Verzija',
    'pack_newest' => 'Најновија верзија',
    'confirm' => 'Унесите :name за потврду',
    'warning' => 'Инсталирање другог софтвера поново инсталира сервер. Светови и фајлови остају, али плагини или модови можда неће одговарати новом софтверу. Потребна је успешна резервна копија из последњих 30 минута и заустављен сервер.',
    'wrong_name' => 'Унесите тачно име сервера.',
    'installing' => 'Нови софтвер се инсталира.',
    'failed' => 'Софтвер није могао да се промени. Старе поставке су враћене.',
    'blocked' => [
        'installing' => 'Сачекајте да сервер заврши инсталацију.',
        'running' => 'Прво зауставите сервер.',
        'backup' => 'Прво направите резервну копију: потребна је успешна из последњих 30 минута.',
    ],
    'invalid' => [
        'egg' => 'Овај софтвер више није на панелу. Изаберите други.',
        'version' => 'Изаберите верзију Minecraft-а.',
        'pack' => 'Унесите ID пакета или линк до његове странице.',
        'pack_version' => 'Унесите ID пакета или линк до његове странице.',
    ],
    'backup_name' => 'Софтвер сервера',
    'backup' => [
        'create' => 'Napravi rezervnu kopiju',
        'running' => 'Pravi se rezervna kopija. Možeš da instaliraš kad bude gotova.',
        'started' => 'Rezervna kopija je pokrenuta. Može potrajati nekoliko minuta.',
        'failed' => 'Rezervna kopija nije mogla da počne.',
        'no_room' => 'Server nema mesta za još jednu kopiju. Prvo obriši staru.',
    ],
];
