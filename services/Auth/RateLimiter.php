<?php
declare(strict_types=1);
namespace DevShark\Services\Auth;
use DevShark\Services\Shared\Store;
use DevShark\Utils\ApiException;
final class RateLimiter
{
    public static function hit(string $operation, int $limit = 20): void
    {
        $key = hash('sha256', $operation . ':' . ($_SERVER['REMOTE_ADDR'] ?? 'cli'));
        $allowed = Store::transaction(static function () use ($key, $limit): bool {
            Store::query('INSERT IGNORE INTO api_rate_limits (bucket,attempts,window_start) VALUES (?,0,UTC_TIMESTAMP())', [$key]);
            $row = Store::row('SELECT attempts, TIMESTAMPDIFF(SECOND,window_start,UTC_TIMESTAMP()) AS age FROM api_rate_limits WHERE bucket=? FOR UPDATE', [$key]);
            if ((int)$row['age'] >= 900) {
                Store::query('UPDATE api_rate_limits SET attempts=1,window_start=UTC_TIMESTAMP() WHERE bucket=?',[$key]);
                return true;
            }
            if ((int)$row['attempts'] >= $limit) { return false; }
            Store::query('UPDATE api_rate_limits SET attempts=attempts+1 WHERE bucket=?',[$key]);
            return true;
        });
        if (!$allowed) { throw new ApiException(429,'RATE_LIMIT','Demasiados intentos. Espera 15 minutos antes de intentar de nuevo.'); }
    }
}
