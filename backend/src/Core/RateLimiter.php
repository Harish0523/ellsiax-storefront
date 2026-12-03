<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class RateLimiter
{
    public static function hit(string $key, int $maxAttempts, int $windowSeconds): bool
    {
        $pdo = Database::connection();
        $now = time();

        $stmt = $pdo->prepare('SELECT attempts, UNIX_TIMESTAMP(window_start) AS win_ts FROM rate_limits WHERE rate_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || ($now - (int) $row['win_ts']) >= $windowSeconds) {
            $upsert = $pdo->prepare(
                'INSERT INTO rate_limits (rate_key, attempts, window_start) VALUES (?, 1, NOW())
                 ON DUPLICATE KEY UPDATE attempts = 1, window_start = NOW()'
            );
            $upsert->execute([$key]);
            return true;
        }

        if ((int) $row['attempts'] >= $maxAttempts) {
            return false;
        }

        $inc = $pdo->prepare('UPDATE rate_limits SET attempts = attempts + 1 WHERE rate_key = ?');
        $inc->execute([$key]);
        return true;
    }

    public static function clear(string $key): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM rate_limits WHERE rate_key = ?');
        $stmt->execute([$key]);
    }
}
