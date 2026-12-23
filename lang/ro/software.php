<?php

declare(strict_types=1);

return [
    'title' => 'Software server',
    'now' => 'Acum: :software',
    'change' => 'Schimbă software-ul',
    'change_to' => 'Schimbă la :software',
    'change_help' => 'Alt software, altă versiune Minecraft sau alt modpack.',
    'steps' => [
        'choose' => 'Alege',
        'backup' => 'Copie de rezervă',
        'confirm' => 'Confirmă',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Pluginuri',
        'mods' => 'Moduri',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Software',
    'egg_help' => 'Doar software-ul care este pe acest panou. Un admin adaugă mai mult în Admin › Eggs.',
    'version' => 'Versiune Minecraft',
    'pack' => 'Modpack',
    'pack_help' => 'Id-ul pachetului sau linkul către pagina lui.',
    'pack_version' => 'Versiune',
    'pack_newest' => 'Cea mai nouă versiune',
    'confirm' => 'Scrie :name pentru a confirma',
    'warning' => 'Instalarea altui software reinstalează serverul. Lumile și fișierele rămân, dar pluginurile sau modurile s-ar putea să nu se potrivească noului software. E nevoie de un backup reușit din ultimele 30 de minute și de serverul oprit.',
    'wrong_name' => 'Scrie exact numele serverului.',
    'installing' => 'Noul software se instalează.',
    'failed' => 'Software-ul nu a putut fi schimbat. Setările vechi au revenit.',
    'blocked' => [
        'installing' => 'Așteaptă până termină serverul instalarea.',
        'running' => 'Oprește mai întâi serverul.',
        'backup' => 'Fă mai întâi un backup: e nevoie de unul reușit din ultimele 30 de minute.',
    ],
    'invalid' => [
        'egg' => 'Acest software nu mai este pe panou. Alege altul.',
        'version' => 'Alege o versiune Minecraft.',
        'pack' => 'Scrie id-ul pachetului sau linkul către pagina lui.',
        'pack_version' => 'Scrie id-ul pachetului sau linkul către pagina lui.',
    ],
    'backup_name' => 'Software server',
    'backup' => [
        'ok' => 'Există o copie de rezervă reușită din ultimele 30 de minute.',
        'create' => 'Creează copie de rezervă',
        'running' => 'Se face o copie de rezervă. Poți instala după ce se termină.',
        'started' => 'Copia de rezervă a pornit. Poate dura câteva minute.',
        'failed' => 'Copia de rezervă nu a putut porni.',
    ],
];
