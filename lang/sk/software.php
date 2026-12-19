<?php

declare(strict_types=1);

return [
    'title' => 'Softvér servera',
    'now' => 'Teraz: :software',
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Pluginy',
        'mods' => 'Mody',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Softvér',
    'egg_help' => 'Iba softvér, ktorý je na tomto paneli. Admin pridá ďalší v Admin › Eggs.',
    'version' => 'Verzia Minecraftu',
    'pack' => 'Modpack',
    'pack_help' => 'Id balíka alebo odkaz na jeho stránku.',
    'pack_version' => 'Verzia',
    'pack_newest' => 'Najnovšia verzia',
    'confirm' => 'Na potvrdenie napíšte :name',
    'warning' => 'Inštalácia iného softvéru server preinštaluje. Svety a súbory zostanú, ale pluginy alebo mody nemusia s novým softvérom fungovať. Je potrebná úspešná záloha z posledných 30 minút a zastavený server.',
    'wrong_name' => 'Napíšte presný názov servera.',
    'installing' => 'Nový softvér sa inštaluje.',
    'failed' => 'Softvér sa nepodarilo zmeniť. Pôvodné nastavenia sú späť.',
    'blocked' => [
        'installing' => 'Počkajte, kým server dokončí inštaláciu.',
        'running' => 'Najprv zastavte server.',
        'backup' => 'Najprv vytvorte zálohu: je potrebná úspešná záloha z posledných 30 minút.',
    ],
    'invalid' => [
        'egg' => 'Tento softvér už na paneli nie je. Vyberte iný.',
        'version' => 'Vyber verziu Minecraftu.',
        'pack' => 'Zadajte id balíka alebo odkaz na jeho stránku.',
        'pack_version' => 'Zadajte id balíka alebo odkaz na jeho stránku.',
    ],
    'backup_name' => 'Softvér servera',
    'backup' => [
        'create' => 'Vytvoriť zálohu',
        'running' => 'Vytvára sa záloha. Inštalovať môžete, keď bude hotová.',
        'started' => 'Záloha spustená. Môže to trvať pár minút.',
        'failed' => 'Zálohu sa nepodarilo spustiť.',
        'no_room' => 'Server nemá miesto na ďalšiu zálohu. Najprv zmažte starú.',
    ],
];
