<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(string $mode = 'public'): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sec = app_config('security')['session'] ?? [];
        $name = $mode === 'admin'
            ? ($sec['admin_name'] ?? 'ELLSIAX_ADMIN_SID')
            : ($sec['name'] ?? 'ELLSIAX_SID');

        session_name($name);
        session_set_cookie_params([
            'lifetime' => (int) ($sec['lifetime'] ?? 7200),
            'path' => '/',
            'domain' => '',
            'secure' => (bool) ($sec['secure'] ?? false),
            'httponly' => true,
            'samesite' => $sec['samesite'] ?? 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
        session_destroy();
    }
}
