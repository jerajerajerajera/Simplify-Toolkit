<?php

declare(strict_types=1);

return [
    'title' => 'Oprogramowanie serwera',
    'now' => 'Teraz: :software',
    'change' => 'Zmień oprogramowanie',
    'change_to' => 'Zmień na :software',
    'change_help' => 'Inne oprogramowanie, inna wersja Minecrafta lub inny modpack.',
    'steps' => [
        'choose' => 'Wybierz',
        'backup' => 'Kopia zapasowa',
        'confirm' => 'Potwierdź',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Pluginy',
        'mods' => 'Mody',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Oprogramowanie',
    'egg_help' => 'Tylko oprogramowanie, które jest na tym panelu. Admin dodaje więcej w Admin › Eggs.',
    'version' => 'Wersja Minecrafta',
    'pack' => 'Modpack',
    'pack_help' => 'Id paczki lub link do jej strony.',
    'pack_version' => 'Wersja',
    'pack_newest' => 'Najnowsza wersja',
    'confirm' => 'Wpisz :name, aby potwierdzić',
    'warning' => 'Instalacja innego oprogramowania instaluje serwer od nowa. Światy i pliki zostają, ale pluginy lub mody mogą nie pasować do nowego oprogramowania. Potrzebna jest udana kopia zapasowa z ostatnich 30 minut i zatrzymany serwer.',
    'wrong_name' => 'Wpisz dokładną nazwę serwera.',
    'installing' => 'Nowe oprogramowanie jest instalowane.',
    'failed' => 'Nie udało się zmienić oprogramowania. Przywrócono stare ustawienia.',
    'blocked' => [
        'installing' => 'Poczekaj, aż serwer skończy instalację.',
        'running' => 'Najpierw zatrzymaj serwer.',
        'backup' => 'Najpierw zrób kopię zapasową: potrzebna jest udana kopia z ostatnich 30 minut.',
    ],
    'invalid' => [
        'egg' => 'Tego oprogramowania nie ma już na panelu. Wybierz inne.',
        'version' => 'Wybierz wersję Minecrafta.',
        'pack' => 'Wpisz id paczki lub link do jej strony.',
        'pack_version' => 'Wpisz id paczki lub link do jej strony.',
    ],
    'backup_name' => 'Oprogramowanie serwera',
    'backup' => [
        'ok' => 'Jest udana kopia zapasowa z ostatnich 30 minut.',
        'create' => 'Utwórz kopię zapasową',
        'running' => 'Trwa tworzenie kopii zapasowej. Instalacja będzie możliwa po jej zakończeniu.',
        'started' => 'Kopia zapasowa rozpoczęta. To może potrwać kilka minut.',
        'failed' => 'Nie udało się rozpocząć kopii zapasowej.',
    ],
];
