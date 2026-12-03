<?php
declare(strict_types=1);

return [
    'default_gateway' => getenv('PAYMENT_GATEWAY') ?: 'pending_provider',
    'gateways' => [
        'pending_provider' => [
            'label' => 'Pending Provider Integration (Manual / TBD)',
            'webhook_secret' => getenv('PAYMENT_WEBHOOK_SECRET') ?: '',
        ],
    ],
];
