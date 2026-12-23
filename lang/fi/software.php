<?php

declare(strict_types=1);

return [
    'title' => 'Palvelinohjelmisto',
    'now' => 'Nyt: :software',
    'change' => 'Vaihda ohjelmisto',
    'change_to' => 'Vaihda: :software',
    'change_help' => 'Muu ohjelmisto, toinen Minecraft-versio tai toinen modipaketti.',
    'steps' => [
        'choose' => 'Valitse',
        'backup' => 'Varmuuskopio',
        'confirm' => 'Vahvista',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Pluginit',
        'mods' => 'Modit',
        'modpack' => 'Modipaketti',
    ],
    'egg' => 'Ohjelmisto',
    'egg_help' => 'Vain tässä paneelissa olevat ohjelmistot. Ylläpitäjä lisää muita kohdassa Admin › Eggs.',
    'version' => 'Minecraft-versio',
    'pack' => 'Modipaketti',
    'pack_help' => 'Paketin tunnus tai linkki sen sivulle.',
    'pack_version' => 'Versio',
    'pack_newest' => 'Uusin versio',
    'confirm' => 'Vahvista kirjoittamalla :name',
    'warning' => 'Toisen ohjelmiston asentaminen asentaa palvelimen uudelleen. Maailmat ja tiedostot säilyvät, mutta lisäosat tai modit eivät ehkä sovi uuteen ohjelmistoon. Tarvitaan onnistunut varmuuskopio viimeiseltä 30 minuutilta, ja palvelimen on oltava pysäytetty.',
    'wrong_name' => 'Kirjoita palvelimen nimi tarkasti.',
    'installing' => 'Uutta ohjelmistoa asennetaan.',
    'failed' => 'Ohjelmistoa ei voitu vaihtaa. Vanhat asetukset palautettiin.',
    'blocked' => [
        'installing' => 'Odota, että palvelimen asennus valmistuu.',
        'running' => 'Pysäytä palvelin ensin.',
        'backup' => 'Tee ensin varmuuskopio: tarvitaan onnistunut varmuuskopio viimeiseltä 30 minuutilta.',
    ],
    'invalid' => [
        'egg' => 'Tätä ohjelmistoa ei ole enää paneelissa. Valitse toinen.',
        'version' => 'Valitse Minecraft-versio.',
        'pack' => 'Kirjoita paketin tunnus tai linkki sen sivulle.',
        'pack_version' => 'Kirjoita paketin tunnus tai linkki sen sivulle.',
    ],
    'backup_name' => 'Palvelinohjelmisto',
    'backup' => [
        'ok' => 'Viimeisen 30 minuutin ajalta on onnistunut varmuuskopio.',
        'create' => 'Tee varmuuskopio',
        'running' => 'Varmuuskopiota tehdään. Voit asentaa, kun se on valmis.',
        'started' => 'Varmuuskopio aloitettu. Tämä voi kestää muutaman minuutin.',
        'failed' => 'Varmuuskopiota ei voitu aloittaa.',
    ],
];
