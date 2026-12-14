<?php
declare(strict_types=1);
namespace DevShark\Services\Incidents;
use DevShark\Services\Shared\Store;
use DevShark\Services\Notifications\PanelNotification;
use DevShark\Services\Access\AccessService;
use DevShark\Utils\Validate;
final class IncidentService
{
    public static function report(array $guard, array $data): void
    {
        $type=Validate::text($data,'tipo',60); $description=Validate::text($data,'descripcion',5000);
        $point=AccessService::point(Validate::text($data,'caseta',100));
        $plate=strtoupper(Validate::text($data,'placa',20,false));
        $moto=$plate ? Store::row('SELECT id FROM motorcycles WHERE plate=?',[$plate]) : null;
        Store::transaction(static function () use ($guard,$type,$description,$point,$moto): void {
            $severity=in_array(strtoupper($type),['ROBO','SALIDA_NO_AUTORIZADA','CRITICA'],true) ? 'CRITICAL' : 'WARNING';
            Store::query('INSERT INTO incidents (motorcycle_id,point_id,reported_by,incident_type,severity,description) VALUES (?,?,?,?,?,?)',[$moto['id'] ?? null,$point['id'],$guard['id'],$type,$severity,$description]);
            $id=Store::id();
            Store::audit((int)$guard['id'],'INCIDENT_REPORTED','incidents:' . $id);
            PanelNotification::admins('INCIDENT_OPEN',(string)$id,$id);
        });
    }
}
