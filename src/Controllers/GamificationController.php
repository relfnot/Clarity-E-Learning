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

    public function getSettings(Request $request): never
    {
        $userId = (int) (($request->user() ?? [])['id'] ?? 0);
        $settings = (new XpService())->getUserSettings($userId);
        Response::json($settings, 200);
    }

    public function updateSettings(Request $request): never
    {
        $userId = (int) (($request->user() ?? [])['id'] ?? 0);
        $settings = (new XpService())->updateUserSettings($userId, $request->body());
        Response::json($settings, 200);
    }

    public function courseLeaderboard(Request $request): never
    {
        $courseId = $request->intParam('id');
        $result = (new XpService())->getCourseLeaderboard($courseId, $request->user() ?? []);
        Response::json($result['items'], 200, $result['meta']);
    }

    public function awardLeaderboardRewards(Request $request): never
    {
        $courseId = $request->intParam('id');
        $result = (new XpService())->awardLeaderboardRewards($courseId, $request->user() ?? [], $request->body());
        Response::json($result['items'], 200, $result['meta']);
    }

    public function getCourseRules(Request $request): never
    {
        $courseId = $request->intParam('id');
        $rules = (new XpService())->getCourseRules($courseId, $request->user() ?? []);
        Response::json($rules, 200);
    }

    public function updateCourseRules(Request $request): never
    {
        $courseId = $request->intParam('id');
        $rules = (new XpService())->updateCourseRules($courseId, $request->user() ?? [], $request->body());
        Response::json($rules, 200);
    }

    public function listCourseBadges(Request $request): never
    {
        $courseId = $request->intParam('id');
        $badges = (new XpService())->listCourseBadges($courseId, $request->user() ?? []);
        Response::json($badges, 200);
    }

    public function storeCourseBadge(Request $request): never
    {
        $courseId = $request->intParam('id');
        $badge = (new XpService())->createCourseBadge($courseId, $request->user() ?? [], $request->body());
        Response::json($badge, 201);
    }

    public function destroyCourseBadge(Request $request): never
    {
        $courseId = $request->intParam('id');
        $badgeId = $request->intParam('badge_id');
        (new XpService())->deleteCourseBadge($courseId, $badgeId, $request->user() ?? []);
        Response::noContent();
    }
}
