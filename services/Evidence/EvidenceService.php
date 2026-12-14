<?php
declare(strict_types=1);
namespace DevShark\Services\Evidence;
use DevShark\Services\Shared\Store;
use DevShark\Utils\ApiException;
final class EvidenceService
{
    public static function directory(): string
    {
        $directory = getenv('DEVSHARK_STORAGE_PATH') ?: DEVSHARK_ROOT . '/uploads/private';
        if (!is_dir($directory) && !mkdir($directory,0700,true) && !is_dir($directory)) {
            throw new ApiException(503,'STORAGE_UNAVAILABLE','No se pudo abrir el almacenamiento de documentos.');
        }
        return $directory;
    }
    public static function upload(string $field, bool $pdf = false): array
    {
        $file = $_FILES[$field] ?? null;
        if (!$file || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)) {
            throw new ApiException(400,'FILE_REQUIRED','Adjunta el archivo ' . $field . '.');
        }
        $size = filesize($file['tmp_name']);
        if (!$size || $size > 8 * 1024 * 1024) { throw new ApiException(413,'FILE_TOO_LARGE','Cada documento debe ocupar como máximo 8 MB.'); }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $types = ['image/jpeg'=>'jpg','image/png'=>'png'];
        if ($pdf) { $types['application/pdf'] = 'pdf'; }
        if (!isset($types[$mime])) { throw new ApiException(400,'INVALID_FILE','Adjunta una imagen JPG/PNG' . ($pdf ? ' o un PDF.' : '.')); }
        if (str_starts_with($mime,'image/')) {
            $dimensions = getimagesize($file['tmp_name']);
            if (!$dimensions || $dimensions[0] > 10000 || $dimensions[1] > 10000) { throw new ApiException(400,'INVALID_IMAGE','La imagen no es válida o excede el tamaño permitido.'); }
        }
        $key = bin2hex(random_bytes(24)) . '.' . $types[$mime];
        $path = self::directory() . '/' . $key;
        if (!move_uploaded_file($file['tmp_name'],$path)) { throw new ApiException(503,'UPLOAD_FAILED','No se pudo guardar el documento.'); }
        return ['key'=>$key,'path'=>$path,'mime'=>$mime,'bytes'=>$size,'hash'=>hash_file('sha256',$path,true)];
    }
    public static function attach(array $file, string $column, int $id, string $type, int $actor): void
    {
        if (!in_array($column,['user_id','motorcycle_id','session_id','incident_id'],true)) { throw new \LogicException('Invalid evidence owner'); }
        Store::query('INSERT INTO evidence_files (' . $column . ',evidence_type,private_key,mime,bytes,sha256,uploaded_by) VALUES (?,?,?,?,?,?,?)',
            [$id,$type,$file['key'],$file['mime'],$file['bytes'],$file['hash'],$actor]);
    }
    public static function cleanup(array $files): void
    {
        foreach ($files as $file) {
            if (isset($file['path']) && is_file($file['path'])) { unlink($file['path']); }
        }
    }
    public static function path(array $file): string
    {
        if (!preg_match('/^[a-f0-9]{48}\.(jpg|png|pdf)$/D',$file['private_key'])) { throw new ApiException(404,'FILE_NOT_FOUND','No se encontró el archivo.'); }
        $path = self::directory() . '/' . $file['private_key'];
        if (!is_file($path)) { throw new ApiException(404,'FILE_NOT_FOUND','No se encontró el archivo.'); }
        return $path;
    }
}
