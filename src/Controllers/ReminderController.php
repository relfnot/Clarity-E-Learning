<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\ReminderService;

final class ReminderController
{
    public function upcomingTasks(Request $request): never
    {
        $daysRaw = $request->query('days', '7');
        $days = is_numeric($daysRaw) ? (int) $daysRaw : 7;
        $result = (new ReminderService())->getUpcomingTasks($request->user() ?? [], $days);
        Response::json($result['items'], 200, $result['meta']);
    }
}
