<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\DashboardService;

final class DashboardController
{
    public function student(Request $request): never
    {
        $payload = (new DashboardService())->getStudentDashboard($request->user() ?? []);
        Response::json($payload, 200);
    }

    public function lecturer(Request $request): never
    {
        $payload = (new DashboardService())->getLecturerDashboard($request->user() ?? []);
        Response::json($payload, 200);
    }
}
