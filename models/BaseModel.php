<?php
declare(strict_types=1);

namespace DevShark\Models;

use DevShark\Config\Database;

abstract class BaseModel
{
    protected const SELECT = '';
    protected const SEARCH = [];
    protected const FILTERS = [];

    public function page(array $filters): array
    {
        if (is_preview()) {
            return ['rows' => [], 'total' => 0, 'page' => 1, 'perPage' => 15];
        }
        [$where, $params] = $this->conditions($filters);
        $pdo = Database::connect();
        $source = '(' . static::SELECT . ') d';
        $count = $pdo->prepare('SELECT COUNT(*) FROM ' . $source . $where);
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $page = min($filters['p'], max(1, (int)ceil($total / 15)));
        $offset = ($page - 1) * 15;
        $statement = $pdo->prepare('SELECT d.* FROM ' . $source . $where . ' ORDER BY d.id DESC LIMIT 15 OFFSET ' . $offset);
        $statement->execute($params);
        return ['rows' => $statement->fetchAll(), 'total' => $total, 'page' => $page, 'perPage' => 15];
    }

    /** Sin LIMIT para exportar el resultado completo de los mismos filtros. */
    public function export(array $filters): \PDOStatement
    {
        [$where, $params] = $this->conditions($filters);
        $statement = Database::connect()->prepare('SELECT d.* FROM (' . static::SELECT . ') d' . $where . ' ORDER BY d.id DESC');
        $statement->execute($params);
        return $statement;
    }

    private function conditions(array $filters): array
    {
        $where = [];
        $params = [];
        if (isset(static::FILTERS['recipient'])) {
            $where[] = 'd.' . static::FILTERS['recipient'] . ' = ?';
            $params[] = (int)(\DevShark\Includes\Auth::user()['id'] ?? 0);
        }
        if ($filters['q'] !== '' && static::SEARCH) {
            $parts = [];
            foreach (static::SEARCH as $column) {
                $parts[] = 'd.' . $column . ' LIKE ?';
                $params[] = '%' . $filters['q'] . '%';
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
        foreach (['status', 'point'] as $key) {
            if ($filters[$key] !== '' && isset(static::FILTERS[$key])) {
                $where[] = 'd.' . static::FILTERS[$key] . ' = ?';
                $params[] = $filters[$key];
            }
        }
        if (isset(static::FILTERS['date'])) {
            $column = 'd.' . static::FILTERS['date'];
            foreach (['from' => '>=', 'to' => '<'] as $key => $operator) {
                if ($filters[$key] !== '') {
                    $date = new \DateTimeImmutable($filters[$key], new \DateTimeZone(config('timezone')));
                    if ($key === 'to') {
                        $date = $date->modify('+1 day');
                    }
                    $where[] = $column . ' ' . $operator . ' ?';
                    $params[] = $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                }
            }
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }
}
