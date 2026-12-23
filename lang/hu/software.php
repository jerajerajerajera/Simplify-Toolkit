<?php

declare(strict_types=1);

return [
    'title' => 'Szerverszoftver',
    'now' => 'Most: :software',
    'change' => 'Szoftver cseréje',
    'change_to' => 'Váltás erre: :software',
    'change_help' => 'Más szoftver, másik Minecraft-verzió vagy másik modpack.',
    'steps' => [
        'choose' => 'Választás',
        'backup' => 'Biztonsági mentés',
        'confirm' => 'Megerősítés',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Pluginek',
        'mods' => 'Modok',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Szoftver',
    'egg_help' => 'Csak a panelen lévő szoftverek. Egy admin többet ad hozzá: Admin › Eggs.',
    'version' => 'Minecraft-verzió',
    'pack' => 'Modpack',
    'pack_help' => 'A csomag azonosítója vagy az oldalára mutató link.',
    'pack_version' => 'Verzió',
    'pack_newest' => 'Legújabb verzió',
    'confirm' => 'A megerősítéshez írd be: :name',
    'warning' => 'Más szoftver telepítése újratelepíti a szervert. A világok és fájlok megmaradnak, de a pluginok vagy modok nem biztos, hogy illenek az új szoftverhez. Szükség van egy sikeres mentésre az elmúlt 30 percből, és a szervernek le kell állnia.',
    'wrong_name' => 'Írd be pontosan a szerver nevét.',
    'installing' => 'Az új szoftver telepítése folyamatban.',
    'failed' => 'A szoftvert nem sikerült cserélni. A régi beállítások visszaálltak.',
    'blocked' => [
        'installing' => 'Várd meg, amíg a szerver telepítése befejeződik.',
        'running' => 'Előbb állítsd le a szervert.',
        'backup' => 'Előbb készíts mentést: sikeres mentés kell az elmúlt 30 percből.',
    ],
    'invalid' => [
        'egg' => 'Ez a szoftver már nincs a panelen. Válassz másikat.',
        'version' => 'Válassz egy Minecraft-verziót.',
        'pack' => 'Írd be a csomag azonosítóját vagy az oldalára mutató linket.',
        'pack_version' => 'Írd be a csomag azonosítóját vagy az oldalára mutató linket.',
    ],
    'backup_name' => 'Szerverszoftver',
    'backup' => [
        'ok' => 'Van sikeres biztonsági mentés az elmúlt 30 percből.',
        'create' => 'Mentés készítése',
        'running' => 'Mentés készül. Ha kész, telepíthetsz.',
        'started' => 'Mentés elindítva. Ez eltarthat néhány percig.',
        'failed' => 'A mentés nem indult el.',
    ],
];
