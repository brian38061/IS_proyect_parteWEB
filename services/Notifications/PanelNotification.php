<?php
declare(strict_types=1);
namespace DevShark\Services\Notifications;
use DevShark\Services\Shared\Store;
final class PanelNotification
{
    public static function admins(string $event, string $reference, ?int $incident = null): void
    {
        $key = $event . ':' . $reference;
        Store::query("INSERT IGNORE INTO notifications (recipient_id,incident_id,event_key,event_type,channel,status)
            SELECT u.id,?,?,?,'PANEL','SENT' FROM users u JOIN roles r ON r.id=u.role_id WHERE r.code='SUPERADMINISTRADOR' AND u.status='ACTIVE'",[$incident,$key,$event]);
    }
}
