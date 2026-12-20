<?php

return [
    'off' => [
        'message' => 'Os backups estão desativados para este servidor (o limite é 0), então nenhum backup pode ser feito.',
        'other' => 'Peça a um administrador para ativar os backups deste servidor.',
    ],
    'full' => [
        'message' => 'Os backups deste servidor estão cheios (:used de :limit).',
        'other' => 'Apague um backup antigo em Backups, ou peça mais a um administrador.',
    ],
    'allow' => 'Permitir 1 backup',
    'allow_more' => 'Permitir mais 1 backup',
    'allow_make' => 'Permitir 1 backup e criá-lo',
    'allow_more_make' => 'Permitir mais 1 backup e criá-lo',
    'allowed' => 'Este servidor agora pode manter :limit backups.',
];
