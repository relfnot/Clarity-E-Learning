<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\CourseRepository;
use App\Repositories\MaterialRepository;
use App\Repositories\ProgressRepository;

final class ProgressService
{
    public const WEIGHT_MATERIALS = 1.0;
    public const WEIGHT_ASSIGNMENTS = 1.0;
    public const WEIGHT_QUIZZES = 1.0;

    private ProgressRepository $progress;
    private MaterialRepository $materials;
    private CourseService $courseService;

    public function __construct(
        ?ProgressRepository $progress = null,
        ?MaterialRepository $materials = null,
        ?CourseService $courseService = null
    ) {
        $this->progress = $progress ?? new ProgressRepository();
        $this->materials = $materials ?? new MaterialRepository();
        $this->courseService = $courseService ?? new CourseService(new CourseRepository());
    }

    /**
     * Rumus progress per mata kuliah (PRD M6 FR5):
     * Gabungan bobot sama rata dari komponen yang memiliki item (materi, tugas, quiz).
     *
     * @param array{
     *   materials_completed: int,
     *   materials_total: int,
     *   assignments_submitted: int,
     *   assignments_total: int,
     *   quizzes_completed: int,
     *   quizzes_total: int
     * } $counts
     * @return array<string, int>
     */
    public static function calculateProgressMetrics(array $counts): array
    {
        $mTotal = max(0, (int) $counts['materials_total']);
        $mDone = min($mTotal, max(0, (int) $counts['materials_completed']));
        $mPct = $mTotal > 0 ? (int) round(($mDone / $mTotal) * 100) : 0;

        $aTotal = max(0, (int) $counts['assignments_total']);
        $aDone = min($aTotal, max(0, (int) $counts['assignments_submitted']));
        $aPct = $aTotal > 0 ? (int) round(($aDone / $aTotal) * 100) : 0;

        $qTotal = max(0, (int) $counts['quizzes_total']);
        $qDone = min($qTotal, max(0, (int) $counts['quizzes_completed']));
        $qPct = $qTotal > 0 ? (int) round(($qDone / $qTotal) * 100) : 0;

        $weightedSum = 0.0;
        $weightSum = 0.0;
        if ($mTotal > 0) {
            $weightedSum += $mPct * self::WEIGHT_MATERIALS;
            $weightSum += self::WEIGHT_MATERIALS;
        }
        if ($aTotal > 0) {
            $weightedSum += $aPct * self::WEIGHT_ASSIGNMENTS;
            $weightSum += self::WEIGHT_ASSIGNMENTS;
        }
        if ($qTotal > 0) {
            $weightedSum += $qPct * self::WEIGHT_QUIZZES;
            $weightSum += self::WEIGHT_QUIZZES;
        }

        $overall = $weightSum > 0 ? (int) round($weightedSum / $weightSum) : 0;

        return [
            'materials_completed' => $mDone,
            'materials_total' => $mTotal,
            'materials_percent' => $mPct,
            'assignments_submitted' => $aDone,
            'assignments_total' => $aTotal,
            'assignments_percent' => $aPct,
            'quizzes_completed' => $qDone,
            'quizzes_total' => $qTotal,
            'quizzes_percent' => $qPct,
            'overall_progress_percent' => $overall,
        ];
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function getMyCourseProgress(int $courseId, array $user): array
    {
        $this->courseService->requireCourseAccess($courseId, $user);
        $userId = (int) $user['id'];
        $counts = $this->progress->getCourseProgressCounts($courseId, $userId);
        $metrics = self::calculateProgressMetrics($counts);

        return [
            'course_id' => $courseId,
            'user_id' => $userId,
        ] + $metrics;
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function recordMaterialAccess(int $materialId, array $user): array
    {
        $material = $this->materials->findById($materialId);
        if ($material === null) {
            throw new HttpException('NOT_FOUND', 'Materi tidak ditemukan.', 404);
        }

        $courseId = (int) $material['course_id'];
        $this->courseService->requireCourseAccess($courseId, $user);

        if (($user['role'] ?? '') === 'mahasiswa') {
            $this->progress->recordMaterialAccess($materialId, (int) $user['id']);
        }

        return [
            'material_id' => $materialId,
            'course_id' => $courseId,
            'recorded' => true,
        ];
    }
}
