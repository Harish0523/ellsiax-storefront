<?php
declare(strict_types=1);

return [
    'app_name' => 'Ellsiax Technologies (Pvt) Ltd',
    'env' => getenv('APP_ENV') ?: 'production',
    'debug' => (getenv('APP_DEBUG') ?: 'false') === 'true',
    'base_url' => rtrim(getenv('APP_URL') ?: 'https://example.ch', '/'),
    'timezone' => 'Europe/Zurich',
    'currency' => 'CHF',
    'language' => 'en',
    'paths' => [
        'root' => dirname(__DIR__),
        'public' => dirname(__DIR__) . '/public',
        'uploads_public' => dirname(__DIR__) . '/public/uploads',
        'business_docs' => dirname(__DIR__) . '/storage/business_docs',
        'logs' => dirname(__DIR__) . '/logs',
    ],
];
