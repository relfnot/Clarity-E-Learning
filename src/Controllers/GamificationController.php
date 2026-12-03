<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\XpService;

final class GamificationController
{
    public function me(Request $request): never
    {
        $user = $request->user() ?? [];
        $userId = (int) ($user['id'] ?? 0);
        $profile = (new XpService())->getProfile($userId, $user);
        Response::json($profile, 200);
    }
}
