<?php
declare(strict_types=1);

namespace DevShark\Services\Audit;

use DevShark\Config\Database;

final class AuditService
{
    public static function record(?int $actorId, string $operation, string $reference, string $result): void
    {
        $statement = Database::connect()->prepare(
            'INSERT INTO audit_logs (actor_id, operation, object_ref, origin, result, occurred_at)
             VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP(6))'
        );
        $statement->execute([$actorId, $operation, $reference, 'WEB', $result]);
    }
}
