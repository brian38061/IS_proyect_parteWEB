<?php
declare(strict_types=1);
namespace DevShark\Utils;
final class Validate
{
    public static function text(array $data, string $key, int $max = 180, bool $required = true): string
    {
        $value = $data[$key] ?? '';
        if (!is_string($value) || mb_strlen(trim($value)) > $max || ($required && trim($value) === '')) {
            throw new ApiException(400, 'INVALID_INPUT', 'Revisa el campo ' . $key . '.');
        }
        return trim($value);
    }
    public static function email(array $data, string $key = 'correo'): string
    {
        $email = mb_strtolower(self::text($data, $key, 254));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new ApiException(400, 'INVALID_EMAIL', 'Escribe un correo válido.'); }
        return $email;
    }
    public static function password(array $data, string $key = 'password'): string
    {
        $password = $data[$key] ?? '';
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 128) {
            throw new ApiException(400, 'INVALID_PASSWORD', 'La contraseña debe tener entre 8 y 128 caracteres.');
        }
        return $password;
    }
    public static function id(array $data, string $key): int
    {
        $value = $data[$key] ?? null;
        if (!is_scalar($value) || !filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            throw new ApiException(400, 'INVALID_ID', 'Selecciona un registro válido.');
        }
        return (int)$value;
    }
}
