<?php

declare(strict_types=1);

return [
    'title' => 'Software del server',
    'now' => 'Ora: :software',
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Plugin',
        'mods' => 'Mod',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Software',
    'egg_help' => 'Solo il software presente su questo pannello. Un admin ne aggiunge altro in Admin › Eggs.',
    'version' => 'Versione di Minecraft',
    'pack' => 'Modpack',
    'pack_help' => 'L\'id del pack o il link alla sua pagina.',
    'pack_version' => 'Versione',
    'pack_newest' => 'Versione più recente',
    'confirm' => 'Scrivi :name per confermare',
    'warning' => 'Installare un altro software reinstalla il server. Mondi e file restano, ma plugin o mod potrebbero non adattarsi al nuovo software. Servono un backup riuscito degli ultimi 30 minuti e il server fermo.',
    'wrong_name' => 'Scrivi il nome esatto del server.',
    'installing' => 'Il nuovo software è in installazione.',
    'failed' => 'Impossibile cambiare il software. Le vecchie impostazioni sono state ripristinate.',
    'blocked' => [
        'installing' => 'Attendi che il server finisca l’installazione.',
        'running' => 'Prima ferma il server.',
        'backup' => 'Prima fai un backup: serve un backup riuscito degli ultimi 30 minuti.',
    ],
    'invalid' => [
        'egg' => 'Questo software non è più sul pannello. Scegline un altro.',
        'version' => 'Scegli una versione di Minecraft.',
        'pack' => 'Scrivi l\'id del pack o il link alla sua pagina.',
        'pack_version' => 'Scrivi l\'id del pack o il link alla sua pagina.',
    ],
    'backup_name' => 'Software del server',
    'backup' => [
        'create' => 'Crea backup',
        'running' => 'È in corso un backup. Potrai installare quando è finito.',
        'started' => 'Backup avviato. Può richiedere qualche minuto.',
        'failed' => 'Impossibile avviare il backup.',
        'no_room' => 'Questo server non ha spazio per un altro backup. Elimina prima un backup vecchio.',
    ],
];
