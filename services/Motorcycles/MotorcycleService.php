<?php
declare(strict_types=1);
namespace DevShark\Services\Motorcycles;
use DevShark\Services\Shared\Store;
use DevShark\Services\Configuration\Eligibility;
use DevShark\Services\Evidence\EvidenceService;
use DevShark\Services\Notifications\PanelNotification;
use DevShark\Utils\ApiException;
use DevShark\Utils\Validate;
final class MotorcycleService
{
    public static function payload(array $row): array
    {
        $states = ['PENDING'=>'PENDIENTE','APPROVED'=>'APROBADA','REJECTED'=>'RECHAZADA','SUSPENDED'=>'SUSPENDIDA','INACTIVE'=>'BAJA'];
        return ['id'=>(int)$row['id'],'placa'=>$row['plate'],'marca'=>$row['brand'],'modelo'=>$row['model'],'color'=>$row['color'],
            'estado'=>$states[$row['status']],'motivoRechazo'=>$row['status_reason']];
    }
    public static function list(int $id): array
    {
        return array_map([self::class,'payload'],Store::rows("SELECT m.* FROM motorcycles m JOIN user_motorcycles um ON um.motorcycle_id=m.id WHERE um.user_id=? AND um.active=1 AND m.status<>'INACTIVE' ORDER BY m.id",[$id]));
    }
    public static function summary(int $id): string
    {
        $states = array_column(self::list($id),'estado');
        foreach (['APROBADA','PENDIENTE','SUSPENDIDA','RECHAZADA'] as $state) { if (in_array($state,$states,true)) { return $state; } }
        return 'SIN_MOTO';
    }
    public static function create(array $user, array $data): array
    {
        $plate = strtoupper(Validate::text($data,'placa',20));
        if (!preg_match('/^[A-Z0-9-]{5,20}$/D',$plate)) { throw new ApiException(400,'INVALID_PLATE','La placa debe tener de 5 a 20 letras, números o guiones.'); }
        $brand=Validate::text($data,'marca',80); $model=Validate::text($data,'modelo',80); $color=Validate::text($data,'color',50);
        $files = [];
        try {
            foreach (['foto'=>false,'fotoPlaca'=>false,'tarjeta'=>true] as $key=>$pdf) { $files[$key]=EvidenceService::upload($key,$pdf); }
            return Store::transaction(static function () use ($user,$plate,$brand,$model,$color,$files): array {
                $owner = Store::row('SELECT id,status FROM users WHERE id=? FOR UPDATE',[$user['id']]);
                if ($owner['status'] !== 'ACTIVE') { throw new ApiException(403,'ACCOUNT_INACTIVE','La cuenta no está activa.'); }
                Eligibility::requireUser((int)$user['id']);
                $count = Store::value("SELECT COUNT(*) FROM user_motorcycles um JOIN motorcycles m ON m.id=um.motorcycle_id WHERE um.user_id=? AND um.active=1 AND m.status IN ('PENDING','APPROVED','SUSPENDED')",[$user['id']]);
                if ((int)$count >= 2) { throw new ApiException(403,'MOTORCYCLE_LIMIT','Ya tienes dos motocicletas que ocupan cupo.'); }
                if (Store::row('SELECT id FROM motorcycles WHERE plate=?',[$plate])) { throw new ApiException(409,'PLATE_EXISTS','Esa placa ya está registrada.'); }
                Store::query("INSERT INTO motorcycles (plate,brand,model,color,status) VALUES (?,?,?,?,'PENDING')",[$plate,$brand,$model,$color]);
                $id = Store::id();
                Store::query('INSERT INTO user_motorcycles (user_id,motorcycle_id) VALUES (?,?)',[$user['id'],$id]);
                foreach (['foto'=>'MOTO','fotoPlaca'=>'PLACA','tarjeta'=>'CIRCULACION'] as $key=>$type) { EvidenceService::attach($files[$key],'motorcycle_id',$id,$type,(int)$user['id']); }
                Store::audit((int)$user['id'],'MOTORCYCLE_REGISTERED','motorcycles:' . $id);
                PanelNotification::admins('MOTORCYCLE_PENDING',(string)$id);
                return self::payload(Store::row('SELECT * FROM motorcycles WHERE id=?',[$id]));
            });
        } catch (\Throwable $error) { EvidenceService::cleanup($files); throw $error; }
    }
    public static function remove(array $user, int $id): void
    {
        Store::transaction(static function () use ($user,$id): void {
            $owner=Store::row('SELECT id,status FROM users WHERE id=? FOR UPDATE',[$user['id']]);
            if (!$owner || $owner['status']!=='ACTIVE') { throw new ApiException(403,'ACCOUNT_INACTIVE','La cuenta no está activa.'); }
            $association = Store::row('SELECT * FROM user_motorcycles WHERE user_id=? AND motorcycle_id=? AND active=1 FOR UPDATE',[$user['id'],$id]);
            if (!$association) { throw new ApiException(404,'MOTORCYCLE_NOT_FOUND','La motocicleta no pertenece a esta cuenta.'); }
            if (Store::row('SELECT * FROM open_accesses WHERE motorcycle_id=? FOR UPDATE',[$id])) { throw new ApiException(409,'MOTORCYCLE_INSIDE','La moto tiene una estancia abierta; primero debe salir.'); }
            Store::query("UPDATE motorcycles SET status='INACTIVE',status_reason='Baja solicitada por propietario' WHERE id=?",[$id]);
            Store::query('UPDATE user_motorcycles SET active=0,ended_at=UTC_TIMESTAMP(6) WHERE id=?',[$association['id']]);
            Store::audit((int)$user['id'],'MOTORCYCLE_DEACTIVATED','motorcycles:' . $id);
        });
    }
    public static function profile(array $user): array
    {
        return ['nombre'=>$user['full_name'],'correo'=>$user['email'],'vigente'=>Eligibility::rosterForUser((int)$user['id']) !== null,'motos'=>self::list((int)$user['id'])];
    }
    public static function history(array $user): array
    {
        $rows = Store::rows("SELECT 'ENTRADA' AS tipo,p.name AS caseta,s.entered_at AS fechaHora,m.plate AS placa
            FROM access_sessions s JOIN user_motorcycles um ON um.id=s.association_id JOIN motorcycles m ON m.id=s.motorcycle_id JOIN access_points p ON p.id=s.entry_point_id WHERE um.user_id=?
            UNION ALL
            SELECT 'SALIDA' AS tipo,p.name AS caseta,s.exited_at AS fechaHora,m.plate AS placa
            FROM access_sessions s JOIN user_motorcycles um ON um.id=s.association_id JOIN motorcycles m ON m.id=s.motorcycle_id JOIN access_points p ON p.id=s.exit_point_id WHERE um.user_id=? AND s.exited_at IS NOT NULL
            ORDER BY fechaHora DESC LIMIT 200",[$user['id'],$user['id']]);
        return array_map(static function ($row): array {
            $row['fechaHora']=(new \DateTimeImmutable($row['fechaHora'],new \DateTimeZone('UTC')))->format(DATE_ATOM);
            return $row;
        },$rows);
    }
}
