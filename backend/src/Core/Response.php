<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function sendSecurityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }

    public static function jsonSuccess(array $data = [], int $status = 200, array $extraHeaders = []): void
    {
        self::sendSecurityHeaders();
        header('Content-Type: application/json; charset=utf-8');
        foreach ($extraHeaders as $k => $v) {
            header("{$k}: {$v}");
        }
        http_response_code($status);
        echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function jsonError(string $code, string $message, int $status = 400, ?array $fields = null): void
    {
        self::sendSecurityHeaders();
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($status);
        $error = ['code' => $code, 'message' => $message];
        if ($fields !== null && $fields !== []) {
            $error['fields'] = $fields;
        }
        echo json_encode(['success' => false, 'error' => $error], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
