<?php
declare(strict_types=1);

namespace App\Core;

final class Logger
{
    public static function log(string $channel, string $level, string $message, array $context = []): void
    {
        $cfg = app_config('app');
        $logDir = $cfg['paths']['logs'] ?? (dirname(__DIR__, 2) . '/logs');
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }

        $safeChannel = preg_replace('/[^a-zA-Z0-9_-]/', '', $channel) ?: 'app';
        $file = rtrim($logDir, '/') . '/' . $safeChannel . '.log';
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $ctxJson = $context !== [] ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES) : '';
        $line = "[{$timestamp}] {$level}: {$message}{$ctxJson}\n";
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    public static function error(string $channel, string $message, array $context = []): void
    {
        self::log($channel, 'ERROR', $message, $context);
    }

    public static function info(string $channel, string $message, array $context = []): void
    {
        self::log($channel, 'INFO', $message, $context);
    }

    public static function security(string $message, array $context = []): void
    {
        self::log('security', 'SECURITY', $message, $context);
    }
}
