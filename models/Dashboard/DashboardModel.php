<?php
declare(strict_types=1);

namespace DevShark\Models\Dashboard;

use DevShark\Config\Database;

final class DashboardModel
{
    public function summary(): array
    {
        $empty = ['inside' => null, 'entries' => null, 'exits' => null, 'incidents' => null,
            'pending' => null, 'users' => null, 'period' => null, 'recent' => [], 'points' => []];
        if (is_preview()) {
            return $empty;
        }
        $pdo = Database::connect();
        $start = (new \DateTimeImmutable('today'))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $end = (new \DateTimeImmutable('tomorrow'))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $data = $empty;
        $data['inside'] = (int)$pdo->query('SELECT COUNT(*) FROM open_accesses')->fetchColumn();
        foreach (['entries' => 'entered_at', 'exits' => 'exited_at'] as $key => $column) {
            $query = $pdo->prepare('SELECT COUNT(*) FROM access_sessions WHERE ' . $column . ' >= ? AND ' . $column . ' < ?');
            $query->execute([$start, $end]);
            $data[$key] = (int)$query->fetchColumn();
        }
        $data['incidents'] = (int)$pdo->query("SELECT COUNT(*) FROM incidents WHERE status IN ('OPEN', 'IN_REVIEW')")->fetchColumn();
        $data['pending'] = (int)$pdo->query("SELECT (SELECT COUNT(*) FROM motorcycles WHERE status='PENDING') + (SELECT COUNT(*) FROM users u JOIN roles r ON r.id=u.role_id WHERE r.code='PROPIETARIO' AND u.owner_review_status='PENDING')")->fetchColumn();
        $data['users'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'ACTIVE'")->fetchColumn();
        $data['period'] = $pdo->query("SELECT name FROM academic_periods WHERE status = 'VIGENTE' ORDER BY starts_on DESC LIMIT 1")->fetchColumn() ?: null;
        $data['recent'] = $pdo->query(
            "SELECT s.id, m.plate, u.full_name, p.name AS point, s.entered_at, s.exited_at, s.status
             FROM access_sessions s
             JOIN motorcycles m ON m.id = s.motorcycle_id
             JOIN user_motorcycles um ON um.id = s.association_id
             JOIN users u ON u.id = um.user_id
             JOIN access_points p ON p.id = s.entry_point_id
             ORDER BY s.entered_at DESC LIMIT 5"
        )->fetchAll();
        $data['points'] = $pdo->query(
            'SELECT p.id, p.name, p.active, COUNT(o.motorcycle_id) AS inside_count
             FROM access_points p
             LEFT JOIN access_sessions s ON s.entry_point_id = p.id
             LEFT JOIN open_accesses o ON o.session_id = s.id
             GROUP BY p.id, p.name, p.active ORDER BY p.id'
        )->fetchAll();
        return $data;
    }
}
