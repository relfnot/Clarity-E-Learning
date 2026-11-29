<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\ProgressService;

final class ProgressController
{
    public function myCourseProgress(Request $request): never
    {
        $courseId = $request->intParam('id');
        $data = (new ProgressService())->getMyCourseProgress($courseId, $request->user() ?? []);
        Response::json($data, 200);
    }

    public function trackMaterialAccess(Request $request): never
    {
        $materialId = $request->intParam('id');
        $data = (new ProgressService())->recordMaterialAccess($materialId, $request->user() ?? []);
        Response::json($data, 200);
    }
}
