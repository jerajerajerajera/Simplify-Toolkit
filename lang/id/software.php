<?php

declare(strict_types=1);

return [
    'title' => 'Perangkat lunak server',
    'now' => 'Sekarang: :software',
    'change' => 'Ganti perangkat lunak',
    'change_to' => 'Ganti ke :software',
    'change_help' => 'Perangkat lunak lain, versi Minecraft lain, atau modpack lain.',
    'steps' => [
        'choose' => 'Pilih',
        'backup' => 'Cadangan',
        'confirm' => 'Konfirmasi',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Plugin',
        'mods' => 'Mod',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Perangkat lunak',
    'egg_help' => 'Hanya perangkat lunak yang ada di panel ini. Admin menambah lainnya di Admin › Eggs.',
    'version' => 'Versi Minecraft',
    'pack' => 'Modpack',
    'pack_help' => 'ID pack atau tautan ke halamannya.',
    'pack_version' => 'Versi',
    'pack_newest' => 'Versi terbaru',
    'confirm' => 'Ketik :name untuk konfirmasi',
    'warning' => 'Memasang perangkat lunak lain akan memasang ulang server. Dunia dan berkas tetap ada, tetapi plugin atau mod mungkin tidak cocok dengan perangkat lunak baru. Diperlukan cadangan yang berhasil dari 30 menit terakhir dan server harus berhenti.',
    'wrong_name' => 'Ketik nama server dengan tepat.',
    'installing' => 'Perangkat lunak baru sedang dipasang.',
    'failed' => 'Perangkat lunak tidak dapat diganti. Pengaturan lama dikembalikan.',
    'blocked' => [
        'installing' => 'Tunggu sampai server selesai dipasang.',
        'running' => 'Hentikan server dulu.',
        'backup' => 'Buat cadangan dulu: diperlukan cadangan yang berhasil dari 30 menit terakhir.',
    ],
    'invalid' => [
        'egg' => 'Perangkat lunak ini sudah tidak ada di panel. Pilih yang lain.',
        'version' => 'Pilih versi Minecraft.',
        'pack' => 'Ketik ID pack atau tautan ke halamannya.',
        'pack_version' => 'Ketik ID pack atau tautan ke halamannya.',
    ],
    'backup_name' => 'Perangkat lunak server',
    'backup' => [
        'ok' => 'Ada cadangan yang berhasil dari 30 menit terakhir.',
        'create' => 'Buat cadangan',
        'running' => 'Cadangan sedang dibuat. Kamu bisa memasang setelah selesai.',
        'started' => 'Cadangan dimulai. Ini bisa memakan beberapa menit.',
        'failed' => 'Cadangan tidak bisa dimulai.',
    ],
];
