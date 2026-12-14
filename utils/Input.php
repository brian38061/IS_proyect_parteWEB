<?php
declare(strict_types=1);

namespace DevShark\Utils;

final class Input
{
    public static function text(array $source, string $key, int $length = 120): string
    {
        $value = $source[$key] ?? '';
        return is_string($value) ? mb_substr(trim($value), 0, $length) : '';
    }

    public static function filters(array $statuses = []): array
    {
        $filters = [
            'q' => self::text($_GET, 'q'), 'status' => self::text($_GET, 'status', 30),
            'point' => self::text($_GET, 'point', 4),
            'from' => self::text($_GET, 'from', 10), 'to' => self::text($_GET, 'to', 10),
            'p' => max(1, min(100000, (int)self::text($_GET, 'p', 6))),
        ];
        if ($filters['status'] !== '' && !in_array($filters['status'], $statuses, true)) {
            abort_page(422, 'Filtro no válido', 'Selecciona un estado de la lista.');
        }
        if ($filters['point'] !== '' && !in_array($filters['point'], ['1', '2'], true)) {
            abort_page(422, 'Caseta no válida', 'Selecciona una de las dos casetas de ESCOM.');
        }
        foreach (['from', 'to'] as $key) {
            if ($filters[$key] !== '') {
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key]);
                if (!$date || $date->format('Y-m-d') !== $filters[$key]) {
                    abort_page(422, 'Fecha no válida', 'Utiliza una fecha válida en los filtros.');
                }
            }
        }
        if ($filters['from'] && $filters['to'] && $filters['from'] > $filters['to']) {
            abort_page(422, 'Periodo no válido', 'La fecha inicial debe ser anterior o igual a la fecha final.');
        }
        return $filters;
    }
}
