<?php
declare(strict_types=1);

namespace DevShark\Config;

use PDO;

final class Database
{
    private static ?PDO $connection = null;

    public static function connect(): PDO
    {
        if (self::$connection === null) {
            $config = require __DIR__ . '/db.php';
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['host'], $config['port'], $config['database'], $config['charset']);
            self::$connection = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]);
            self::$connection->exec("SET time_zone = '+00:00'");
        }
        return self::$connection;
    }
}
