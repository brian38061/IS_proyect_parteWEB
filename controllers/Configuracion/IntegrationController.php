<?php
declare(strict_types=1);
namespace DevShark\Controllers\Configuracion;
use DevShark\Includes\Auth;
use DevShark\Services\Shared\Store;
use DevShark\Services\Configuration\AdminService;
use DevShark\Services\Evidence\EvidenceService;
use DevShark\Utils\ApiException;
use DevShark\Utils\Validate;
final class IntegrationController
{
    public function index(): void
    {
        if (is_preview()) { abort_page(403,'Inicia sesión para administrar','La gestión institucional requiere una cuenta de superadministrador.'); }
        render('superAdmin/configuracion/gestion',[
            'pageTitle'=>'Gestión institucional','section'=>'configuracion',
            'periods'=>Store::rows('SELECT * FROM academic_periods ORDER BY starts_on DESC'),
            'preview'=>$_SESSION['roster_preview'] ?? [],
            'pageCss'=>['css/superAdmin/gestion.css'],
        ]);
    }
    public function submit(): void
    {
        $back='gestion-institucional';
        try {
            $actor=(int)Auth::user()['id'];
            $action=Validate::text($_POST,'accion',40);
            switch ($action) {
                case 'revisar-propietario': $back='usuarios'; \DevShark\Services\Auth\OwnerApproval::review($_POST,$actor); break;
                case 'restablecer-propietario': $back='usuarios'; \DevShark\Services\Auth\OwnerApproval::resetPassword($_POST,$actor); break;
                case 'crear-guardia': AdminService::createGuard($_POST,$actor); break;
                case 'crear-periodo': AdminService::period($_POST,$actor); break;
                case 'estado-periodo': AdminService::periodState($_POST,$actor); break;
                case 'padron-individual': AdminService::saveRoster([AdminService::rosterRow($_POST)],$actor); break;
                case 'padron-previsualizar':
                    $_SESSION['roster_preview']=AdminService::previewCsv();
                    flash('success','Revisa las filas antes de confirmar la importación.');
                    redirect($back);
                case 'padron-confirmar':
                    $rows=$_SESSION['roster_preview'] ?? [];
                    if (!$rows) { throw new ApiException(400,'NO_PREVIEW','Primero selecciona y revisa el archivo CSV.'); }
                    AdminService::saveRoster($rows,$actor);
                    unset($_SESSION['roster_preview']);
                    break;
                case 'estado-moto': $back='motocicletas'; AdminService::motorcycleState($_POST,$actor); break;
                case 'estado-usuario': $back='usuarios'; AdminService::userState($_POST,$actor); break;
                case 'resolver-incidencia': $back='incidencias'; AdminService::resolveIncident($_POST,$actor); break;
                case 'leer-notificacion':
                    $back='notificaciones'; $id=Validate::id($_POST,'id');
                    Store::query("UPDATE notifications SET status='READ',read_at=UTC_TIMESTAMP(6) WHERE id=? AND recipient_id=? AND channel='PANEL'",[$id,$actor]); break;
                default: throw new ApiException(400,'UNKNOWN_ACTION','La operación no existe.');
            }
            flash('success','Los cambios se guardaron correctamente.');
        } catch (ApiException $error) { flash('error',$error->getMessage()); }
        catch (\PDOException $error) {
            if ($error->getCode()!=='23000') { throw $error; }
            flash('error','El identificador ya existe o los datos cambiaron. Revisa el registro.');
        }
        redirect($back);
    }
    public function detail(): void
    {
        if (is_preview()) { abort_page(403,'Inicia sesión para consultar','Esta información requiere una sesión de superadministrador.'); }
        $kind=is_string($_GET['tipo'] ?? null) ? $_GET['tipo'] : '';
        $id=Validate::id($_GET,'id');
        $queries=[
            'motocicleta'=>"SELECT m.id,m.plate,m.brand,m.model,m.color,m.status,m.status_reason,u.full_name,u.email FROM motorcycles m LEFT JOIN user_motorcycles um ON um.motorcycle_id=m.id AND um.active=1 LEFT JOIN users u ON u.id=um.user_id WHERE m.id=?",
            'usuario'=>"SELECT u.id,u.full_name,u.login_id,u.institutional_id,u.email,u.status,u.owner_review_status,u.owner_review_reason,u.owner_reviewed_at,r.code AS role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?",
            'incidencia'=>"SELECT id,incident_type,severity,description,status,resolution FROM incidents WHERE id=?",
        ];
        if (!isset($queries[$kind])) { abort_page(404,'Registro no encontrado','El tipo de registro no existe.'); }
        $record=Store::row($queries[$kind],[$id]);
        if (!$record) { abort_page(404,'Registro no encontrado','El registro no existe.'); }
        $column=['motocicleta'=>'motorcycle_id','usuario'=>'user_id','incidencia'=>'incident_id'][$kind];
        $files=Store::rows('SELECT id,evidence_type,mime,bytes FROM evidence_files WHERE ' . $column . '=?',[$id]);
        render('superAdmin/configuracion/detalle',['pageTitle'=>'Detalle del registro','section'=>['motocicleta'=>'motocicletas','usuario'=>'usuarios','incidencia'=>'incidencias'][$kind],
            'kind'=>$kind,'record'=>$record,'files'=>$files,'pageCss'=>['css/superAdmin/gestion.css']]);
    }
    public function file(): void
    {
        if (is_preview()) { abort_page(403,'Inicia sesión para consultar','Los documentos requieren una sesión de superadministrador.'); }
        $id=Validate::id($_GET,'id');
        $file=Store::row('SELECT * FROM evidence_files WHERE id=?',[$id]);
        if (!$file) { abort_page(404,'Documento no encontrado','El archivo no existe.'); }
        $path=EvidenceService::path($file);
        $extension=['image/jpeg'=>'jpg','image/png'=>'png','application/pdf'=>'pdf'][$file['mime']] ?? 'bin';
        Store::audit((int)Auth::user()['id'],'EVIDENCE_DOWNLOADED','evidence_files:' . $id);
        header('Content-Type: ' . $file['mime']);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="devshark-documento-' . $id . '.' . $extension . '"');
        header("Content-Security-Policy: sandbox; default-src 'none'");
        readfile($path);
    }
}
