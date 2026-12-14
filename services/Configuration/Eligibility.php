<?php
declare(strict_types=1);
namespace DevShark\Services\Configuration;
use DevShark\Services\Shared\Store;
use DevShark\Utils\ApiException;
final class Eligibility
{
    public static function period(): array
    {
        $today = date('Y-m-d');
        $period = Store::row("SELECT * FROM academic_periods WHERE status='VIGENTE' AND starts_on<=? AND ends_on>=?",[$today,$today]);
        if (!$period) { throw new ApiException(409,'NO_ACTIVE_PERIOD','No hay un periodo académico vigente configurado.'); }
        return $period;
    }
    public static function rosterForUser(int $id): ?array
    {
        return Store::row("SELECT current_roster.* FROM users u
            JOIN institutional_roster original ON original.id=u.roster_id
            JOIN institutional_roster current_roster ON current_roster.unit_id=original.unit_id AND current_roster.type_id=original.type_id AND current_roster.institutional_id=original.institutional_id
            JOIN academic_periods p ON p.id=current_roster.period_id
            WHERE u.id=? AND u.owner_review_status='APPROVED' AND u.status='ACTIVE' AND current_roster.eligible=1 AND p.status='VIGENTE' AND p.starts_on<=? AND p.ends_on>=?",
            [$id,date('Y-m-d'),date('Y-m-d')]);
    }
    public static function requireUser(int $id): array
    {
        $row = self::rosterForUser($id);
        if (!$row) { throw new ApiException(403,'ROSTER_EXPIRED','Tu registro no está vigente en el padrón del periodo actual.'); }
        return $row;
    }
}
