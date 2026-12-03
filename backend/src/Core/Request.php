<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    private array $jsonBody = [];

    public function __construct()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $this->jsonBody = $decoded;
                }
            }
        }
    }

    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        return '/' . trim($path, '/');
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->jsonBody)) {
            return $this->jsonBody[$key];
        }
        if (array_key_exists($key, $_POST)) {
            return $_POST[$key];
        }
        return $default;
    }

    public function all(): array
    {
        return array_merge($_POST, $this->jsonBody);
    }

    public function rawBody(): string
    {
        return (string) (file_get_contents('php://input') ?: '');
    }

    public function header(string $serverKey): ?string
    {
        return isset($_SERVER[$serverKey]) ? trim((string) $_SERVER[$serverKey]) : null;
    }

    public function csrfToken(): ?string
    {
        $headerName = app_config('security')['csrf_header'] ?? 'HTTP_X_CSRF_TOKEN';
        $fromHeader = $this->header($headerName);
        if ($fromHeader !== null && $fromHeader !== '') {
            return $fromHeader;
        }
        $fromBody = $this->input('_token');
        return is_string($fromBody) ? trim($fromBody) : null;
    }

    public function file(string $key): ?array
    {
        return $_FILES[$key] ?? null;
    }

    public function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
