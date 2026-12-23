<?php

declare(strict_types=1);

return [
    'title' => 'Software del servidor',
    'now' => 'Ahora: :software',
    'change' => 'Cambiar software',
    'change_to' => 'Cambiar a :software',
    'change_help' => 'Otro software, otra versión de Minecraft u otro modpack.',
    'steps' => [
        'choose' => 'Elegir',
        'backup' => 'Copia de seguridad',
        'confirm' => 'Confirmar',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Plugins',
        'mods' => 'Mods',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Software',
    'egg_help' => 'Solo el software que está en este panel. Un admin añade más en Admin › Eggs.',
    'version' => 'Versión de Minecraft',
    'pack' => 'Modpack',
    'pack_help' => 'El id del pack o el enlace a su página.',
    'pack_version' => 'Versión',
    'pack_newest' => 'Versión más reciente',
    'confirm' => 'Escribe :name para confirmar',
    'warning' => 'Instalar otro software reinstala el servidor. Tus mundos y archivos se quedan, pero los plugins o mods quizá no encajen con el nuevo software. Se necesita una copia de seguridad correcta de los últimos 30 minutos y el servidor detenido.',
    'wrong_name' => 'Escribe el nombre exacto del servidor.',
    'installing' => 'Se está instalando el nuevo software.',
    'failed' => 'No se pudo cambiar el software. Se ha vuelto a la configuración anterior.',
    'blocked' => [
        'installing' => 'Espera a que el servidor termine de instalarse.',
        'running' => 'Detén primero el servidor.',
        'backup' => 'Haz primero una copia de seguridad: se necesita una correcta de los últimos 30 minutos.',
    ],
    'invalid' => [
        'egg' => 'Este software ya no está en el panel. Elige otro.',
        'version' => 'Elige una versión de Minecraft.',
        'pack' => 'Escribe el id del pack o el enlace a su página.',
        'pack_version' => 'Escribe el id del pack o el enlace a su página.',
    ],
    'backup_name' => 'Software del servidor',
    'backup' => [
        'ok' => 'Hay una copia de seguridad correcta de los últimos 30 minutos.',
        'create' => 'Crear copia de seguridad',
        'running' => 'Se está haciendo una copia de seguridad. Podrás instalar cuando termine.',
        'started' => 'Copia de seguridad iniciada. Puede tardar unos minutos.',
        'failed' => 'No se pudo iniciar la copia de seguridad.',
    ],
];
