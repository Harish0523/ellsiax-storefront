<?php
declare(strict_types=1);

return [
    'enabled' => (getenv('MAIL_ENABLED') ?: 'false') === 'true',
    'driver' => getenv('MAIL_DRIVER') ?: 'mail', // 'smtp' or 'mail'
    'host' => getenv('MAIL_HOST') ?: '',
    'port' => (int) (getenv('MAIL_PORT') ?: 587),
    'username' => getenv('MAIL_USERNAME') ?: '',
    'password' => getenv('MAIL_PASSWORD') ?: '',
    'encryption' => getenv('MAIL_ENCRYPTION') ?: 'tls',
    'from_address' => getenv('MAIL_FROM_ADDRESS') ?: 'noreply@example.ch',
    'from_name' => getenv('MAIL_FROM_NAME') ?: 'Ellsiax Technologies (Pvt) Ltd',
    'admin_alert_address' => getenv('MAIL_ADMIN_ALERT') ?: 'orders@example.ch',
];
