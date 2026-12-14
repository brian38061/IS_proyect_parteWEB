<?php
declare(strict_types=1);
namespace DevShark\Services\Notifications;
use DevShark\Utils\ApiException;
final class MailService
{
    public static function code(string $recipient, string $code, string $purpose): void
    {
        $subject = $purpose === 'VERIFY' ? 'Verifica tu correo en DevShark' : 'Recupera tu acceso a DevShark';
        $body = "Tu código de DevShark es: " . $code . "\nVence en 10 minutos y sólo puede usarse una vez.\nSi no lo solicitaste, puedes ignorar este mensaje.";
        $transport = getenv('DEVSHARK_MAIL_TRANSPORT') ?: 'mail';
        if ($transport === 'log' && config('environment') === 'local') {
            $line = json_encode(['to'=>$recipient,'purpose'=>$purpose,'code'=>$code,'createdAt'=>gmdate(DATE_ATOM)],JSON_THROW_ON_ERROR) . "\n";
            if (file_put_contents(DEVSHARK_ROOT . '/tmp/mail-development.jsonl',$line,FILE_APPEND | LOCK_EX) === false) {
                throw new ApiException(503,'MAIL_UNAVAILABLE','No se pudo entregar el código.');
            }
            return;
        }
        $local=is_file(DEVSHARK_ROOT . '/config/mail.local.php') ? require DEVSHARK_ROOT . '/config/mail.local.php' : [];
        $from = getenv('DEVSHARK_MAIL_FROM') ?: ($local['from'] ?? 'noreply@devshark.com.mx');
        if (!filter_var($from,FILTER_VALIDATE_EMAIL)) { throw new ApiException(503,'MAIL_CONFIGURATION','Falta configurar el correo del servidor.'); }
        $headers = ['From'=>'DevShark <' . $from . '>','MIME-Version'=>'1.0','Content-Type'=>'text/plain; charset=UTF-8'];
        if (!mail($recipient,'=?UTF-8?B?' . base64_encode($subject) . '?=',$body,$headers)) {
            throw new ApiException(503,'MAIL_UNAVAILABLE','No se pudo enviar el código. Intenta reenviarlo desde la pantalla de verificación.');
        }
    }
}
