<?php

declare(strict_types=1);

return [
    'title' => 'Software serveru',
    'now' => 'Nyní: :software',
    'change' => 'Změnit software',
    'change_to' => 'Změnit na :software',
    'change_help' => 'Jiný software, jiná verze Minecraftu nebo jiný modpack.',
    'steps' => [
        'choose' => 'Vybrat',
        'backup' => 'Záloha',
        'confirm' => 'Potvrdit',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Pluginy',
        'mods' => 'Mody',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Software',
    'egg_help' => 'Jen software, který je na tomto panelu. Admin přidá další v Admin › Eggs.',
    'version' => 'Verze Minecraftu',
    'pack' => 'Modpack',
    'pack_help' => 'Id balíčku nebo odkaz na jeho stránku.',
    'pack_version' => 'Verze',
    'pack_newest' => 'Nejnovější verze',
    'confirm' => 'Pro potvrzení napište :name',
    'warning' => 'Instalace jiného softwaru server přeinstaluje. Světy a soubory zůstanou, ale pluginy nebo mody nemusí s novým softwarem fungovat. Je potřeba úspěšná záloha z posledních 30 minut a zastavený server.',
    'wrong_name' => 'Napište přesný název serveru.',
    'installing' => 'Nový software se instaluje.',
    'failed' => 'Software se nepodařilo změnit. Původní nastavení je zpět.',
    'blocked' => [
        'installing' => 'Počkejte, až se server dokončí instalaci.',
        'running' => 'Nejprve zastavte server.',
        'backup' => 'Nejprve vytvořte zálohu: je potřeba úspěšná záloha z posledních 30 minut.',
    ],
    'invalid' => [
        'egg' => 'Tento software už na panelu není. Vyberte jiný.',
        'version' => 'Vyber verzi Minecraftu.',
        'pack' => 'Zadejte id balíčku nebo odkaz na jeho stránku.',
        'pack_version' => 'Zadejte id balíčku nebo odkaz na jeho stránku.',
    ],
    'backup_name' => 'Software serveru',
    'backup' => [
        'ok' => 'Existuje úspěšná záloha z posledních 30 minut.',
        'create' => 'Vytvořit zálohu',
        'running' => 'Vytváří se záloha. Instalovat můžete, až bude hotová.',
        'started' => 'Záloha spuštěna. Může to trvat pár minut.',
        'failed' => 'Zálohu se nepodařilo spustit.',
    ],
];
