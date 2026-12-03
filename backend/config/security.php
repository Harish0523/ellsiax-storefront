<?php
declare(strict_types=1);

return [
    'session' => [
        'name' => 'ELLSIAX_SID',
        'admin_name' => 'ELLSIAX_ADMIN_SID',
        'lifetime' => 7200,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ],
    'csrf_header' => 'HTTP_X_CSRF_TOKEN',
    'rate_limits' => [
        'login_max_attempts' => 5,
        'login_window_seconds' => 900,
        'form_max_attempts' => 10,
        'form_window_seconds' => 600,
    ],
    'uploads' => [
        'max_image_bytes' => 4 * 1024 * 1024,
        'allowed_image_mimes' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ],
        'max_doc_bytes' => 5 * 1024 * 1024,
        'allowed_doc_mimes' => [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
        ],
    ],
    'password_reset_ttl_minutes' => 60,
    'cors_allowed_origins' => array_filter(array_map('trim', explode(',', getenv('CORS_ORIGINS') ?: ''))),
];
