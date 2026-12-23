<?php

declare(strict_types=1);

return [
    'title' => 'Serverprogramvare',
    'now' => 'Nå: :software',
    'change' => 'Bytt programvare',
    'change_to' => 'Bytt til :software',
    'change_help' => 'Annen programvare, en annen Minecraft-versjon eller en annen modpakke.',
    'steps' => [
        'choose' => 'Velg',
        'backup' => 'Sikkerhetskopi',
        'confirm' => 'Bekreft',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Plugins',
        'mods' => 'Mods',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Programvare',
    'egg_help' => 'Bare programvare som finnes på dette panelet. En admin legger til mer under Admin › Eggs.',
    'version' => 'Minecraft-versjon',
    'pack' => 'Modpack',
    'pack_help' => 'Pakkens id eller lenken til siden dens.',
    'pack_version' => 'Versjon',
    'pack_newest' => 'Nyeste versjon',
    'confirm' => 'Skriv :name for å bekrefte',
    'warning' => 'Å installere annen programvare installerer serveren på nytt. Verdener og filer blir, men plugins eller mods passer kanskje ikke med den nye programvaren. Det trengs en vellykket sikkerhetskopi fra de siste 30 minuttene, og serveren må være stoppet.',
    'wrong_name' => 'Skriv servernavnet nøyaktig.',
    'installing' => 'Den nye programvaren installeres.',
    'failed' => 'Programvaren kunne ikke byttes. De gamle innstillingene er tilbake.',
    'blocked' => [
        'installing' => 'Vent til serveren er ferdig installert.',
        'running' => 'Stopp serveren først.',
        'backup' => 'Ta først en sikkerhetskopi: det trengs en vellykket fra de siste 30 minuttene.',
    ],
    'invalid' => [
        'egg' => 'Denne programvaren finnes ikke lenger på panelet. Velg en annen.',
        'version' => 'Velg en Minecraft-versjon.',
        'pack' => 'Skriv pakkens id eller lenken til siden dens.',
        'pack_version' => 'Skriv pakkens id eller lenken til siden dens.',
    ],
    'backup_name' => 'Serverprogramvare',
    'backup' => [
        'ok' => 'Det finnes en vellykket sikkerhetskopi fra de siste 30 minuttene.',
        'create' => 'Ta sikkerhetskopi',
        'running' => 'En sikkerhetskopi lages. Du kan installere når den er ferdig.',
        'started' => 'Sikkerhetskopi startet. Det kan ta noen minutter.',
        'failed' => 'Sikkerhetskopien kunne ikke starte.',
    ],
];
