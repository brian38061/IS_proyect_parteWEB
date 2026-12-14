<?php
declare(strict_types=1);

namespace DevShark\Models\Notificaciones;

use DevShark\Models\BaseModel;

final class NotificacionModel extends BaseModel
{
    protected const SELECT = 'SELECT n.id, n.event_type, n.channel, n.status, n.recipient_id, n.created_at AS occurred_at FROM notifications n WHERE n.channel = \'PANEL\'';
    protected const SEARCH = ['event_type'];
    protected const FILTERS = [
    'status' => 'status', 'recipient' => 'recipient_id'
];
}
