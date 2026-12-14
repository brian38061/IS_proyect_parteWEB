<?php
declare(strict_types=1);
namespace DevShark\Services\Shared;
use DevShark\Config\Database;
final class Store
{
    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $statement = Database::connect()->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
    public static function row(string $sql, array $params = []): ?array { return self::query($sql, $params)->fetch() ?: null; }
    public static function rows(string $sql, array $params = []): array { return self::query($sql, $params)->fetchAll(); }
    public static function value(string $sql, array $params = []): mixed { return self::query($sql, $params)->fetchColumn(); }
    public static function id(): int { return (int)Database::connect()->lastInsertId(); }
    public static function transaction(callable $work): mixed
    {
        $pdo = Database::connect();
        if ($pdo->inTransaction()) { return $work(); }
        $pdo->beginTransaction();
        try { $result = $work(); $pdo->commit(); return $result; }
        catch (\Throwable $error) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $error; }
    }
    public static function audit(?int $actor, string $operation, string $object, array $metadata = [], string $result = 'SUCCESS'): void
    {
        self::query('INSERT INTO audit_logs (actor_id,operation,object_ref,origin,result,metadata) VALUES (?,?,?,?,?,?)',
            [$actor,$operation,$object,defined('DEVSHARK_API') ? 'ANDROID' : 'WEB',$result,json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }
}
