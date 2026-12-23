<?php

declare(strict_types=1);

return [
    'title' => 'Sunucu yazılımı',
    'now' => 'Şu an: :software',
    'change' => 'Yazılımı değiştir',
    'change_to' => ':software olarak değiştir',
    'change_help' => 'Başka bir yazılım, başka bir Minecraft sürümü veya başka bir modpack.',
    'steps' => [
        'choose' => 'Seç',
        'backup' => 'Yedek',
        'confirm' => 'Onayla',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Eklentiler',
        'mods' => 'Modlar',
        'modpack' => 'Mod paketi',
    ],
    'egg' => 'Yazılım',
    'egg_help' => 'Yalnızca bu paneldeki yazılımlar. Bir admin Admin › Eggs altından daha fazlasını ekler.',
    'version' => 'Minecraft sürümü',
    'pack' => 'Mod paketi',
    'pack_help' => 'Paketin kimliği veya sayfasının bağlantısı.',
    'pack_version' => 'Sürüm',
    'pack_newest' => 'En yeni sürüm',
    'confirm' => 'Onaylamak için :name yazın',
    'warning' => 'Başka yazılım kurmak sunucuyu yeniden kurar. Dünyalar ve dosyalar kalır, ancak eklentiler veya modlar yeni yazılıma uymayabilir. Son 30 dakikadan başarılı bir yedek gerekir ve sunucu durdurulmuş olmalıdır.',
    'wrong_name' => 'Sunucu adını tam olarak yazın.',
    'installing' => 'Yeni yazılım kuruluyor.',
    'failed' => 'Yazılım değiştirilemedi. Eski ayarlar geri yüklendi.',
    'blocked' => [
        'installing' => 'Sunucunun kurulumu bitirmesini bekleyin.',
        'running' => 'Önce sunucuyu durdurun.',
        'backup' => 'Önce yedek alın: son 30 dakikadan başarılı bir yedek gerekir.',
    ],
    'invalid' => [
        'egg' => 'Bu yazılım artık panelde değil. Başka birini seçin.',
        'version' => 'Bir Minecraft sürümü seçin.',
        'pack' => 'Paketin kimliğini veya sayfasının bağlantısını yazın.',
        'pack_version' => 'Paketin kimliğini veya sayfasının bağlantısını yazın.',
    ],
    'backup_name' => 'Sunucu yazılımı',
    'backup' => [
        'ok' => 'Son 30 dakikadan başarılı bir yedek var.',
        'create' => 'Yedek al',
        'running' => 'Yedek alınıyor. Bitince kurabilirsin.',
        'started' => 'Yedek başladı. Birkaç dakika sürebilir.',
        'failed' => 'Yedek başlatılamadı.',
    ],
];
