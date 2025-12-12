<?php

return [
    'db' => [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'name' => getenv('DB_NAME') ?: 'steak_house',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: ''
    ],
    'app' => [
        'primary_whatsapp' => getenv('PRIMARY_WHATSAPP') ?: '6281234567890',
        'bank_transfer_info' => 'BCA 889 517 0298 a/n Rudy Juniardy',
        'proof_required' => true,
        'cod_max_amount' => 50000
    ]
];
