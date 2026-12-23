<?php

declare(strict_types=1);

return [
    'title' => 'Serverprogramvara',
    'now' => 'Nu: :software',
    'change' => 'Byt programvara',
    'change_to' => 'Byt till :software',
    'change_help' => 'Annan programvara, en annan Minecraft-version eller ett annat modpack.',
    'steps' => [
        'choose' => 'Välj',
        'backup' => 'Säkerhetskopia',
        'confirm' => 'Bekräfta',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Plugins',
        'mods' => 'Mods',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Programvara',
    'egg_help' => 'Bara programvara som finns på den här panelen. En admin lägger till mer under Admin › Eggs.',
    'version' => 'Minecraft-version',
    'pack' => 'Modpack',
    'pack_help' => 'Packets id eller länken till dess sida.',
    'pack_version' => 'Version',
    'pack_newest' => 'Senaste versionen',
    'confirm' => 'Skriv :name för att bekräfta',
    'warning' => 'Att installera annan programvara installerar om servern. Världar och filer finns kvar, men plugins eller moddar kanske inte passar den nya programvaran. Det krävs en lyckad säkerhetskopia från de senaste 30 minuterna och att servern är stoppad.',
    'wrong_name' => 'Skriv serverns namn exakt.',
    'installing' => 'Den nya programvaran installeras.',
    'failed' => 'Programvaran kunde inte bytas. De gamla inställningarna är tillbaka.',
    'blocked' => [
        'installing' => 'Vänta tills servern har installerats klart.',
        'running' => 'Stoppa servern först.',
        'backup' => 'Gör först en säkerhetskopia: det krävs en lyckad från de senaste 30 minuterna.',
    ],
    'invalid' => [
        'egg' => 'Den här programvaran finns inte längre på panelen. Välj en annan.',
        'version' => 'Välj en Minecraft-version.',
        'pack' => 'Skriv packets id eller länken till dess sida.',
        'pack_version' => 'Skriv packets id eller länken till dess sida.',
    ],
    'backup_name' => 'Serverprogramvara',
    'backup' => [
        'ok' => 'Det finns en lyckad säkerhetskopia från de senaste 30 minuterna.',
        'create' => 'Skapa säkerhetskopia',
        'running' => 'En säkerhetskopia görs. Du kan installera när den är klar.',
        'started' => 'Säkerhetskopia startad. Det kan ta några minuter.',
        'failed' => 'Säkerhetskopian kunde inte starta.',
    ],
];
