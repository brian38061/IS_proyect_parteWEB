<?php
declare(strict_types=1);

namespace DevShark\Utils;

/** Límite por IP persistente, compartido entre sesiones del navegador. */
final class LoginRateLimiter
{
    private string $file;

    public function __construct(string $ip)
    {
        $directory = DEVSHARK_ROOT . '/tmp/login-throttle';
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException('No se pudo crear el directorio del límite de acceso.');
        }
        $this->file = $directory . '/' . hash('sha256', $ip) . '.json';
    }

    public function allow(): bool
    {
        $handle = fopen($this->file, 'c+');
        if (!$handle) {
            throw new \RuntimeException('No se pudo verificar el límite de acceso.');
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                throw new \RuntimeException('No se pudo bloquear el registro de acceso.');
            }
            $data = json_decode(stream_get_contents($handle), true) ?: [];
            $attempts = array_values(array_filter($data, static fn($time) => is_int($time) && $time > time() - 900));
            $allowed = count($attempts) < 10;
            if ($allowed) {
                $attempts[] = time();
            }
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($attempts));
            return $allowed;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
