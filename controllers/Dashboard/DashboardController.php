<?php
declare(strict_types=1);
namespace DevShark\Controllers\Dashboard;
use DevShark\Models\Dashboard\DashboardModel;
final class DashboardController
{
    public function index(): void
    {
        render('superAdmin/dashboard', [
            'pageTitle' => 'Resumen general', 'section' => 'dashboard',
            'summary' => (new DashboardModel())->summary(),
            'pageCss' => ['css/superAdmin/dashboard.css'], 'pageJs' => ['js/superAdmin/dashboard.js'],
        ]);
    }
}
