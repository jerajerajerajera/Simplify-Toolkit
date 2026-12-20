<?php

return [
    'off' => [
        'message' => 'Bu sunucu için yedekler kapalı (yedek sınırı 0), bu yüzden yedek alınamaz.',
        'other' => 'Bu sunucu için yedekleri açması için bir yöneticiye sorun.',
    ],
    'full' => [
        'message' => 'Bu sunucunun yedekleri dolu (:used / :limit).',
        'other' => 'Yedekler altında eski bir yedeği silin veya bir yöneticiden daha fazlasını isteyin.',
    ],
    'allow' => '1 yedeğe izin ver',
    'allow_more' => '1 yedeğe daha izin ver',
    'allow_make' => '1 yedeğe izin ver ve al',
    'allow_more_make' => '1 yedeğe daha izin ver ve al',
    'allowed' => 'Bu sunucu artık :limit yedek tutabilir.',
];
