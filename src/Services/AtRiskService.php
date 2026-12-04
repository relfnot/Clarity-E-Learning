<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DateTimeHelper;
use App\Repositories\AtRiskRepository;
use App\Repositories\CourseRepository;
use DateTimeImmutable;

final class AtRiskService
{
    private AtRiskRepository $repo;
    private CourseService $courseService;
    /** @var array<string, int|float> */
    private array $config;

    public function __construct(?AtRiskRepository $repo = null, ?CourseService $courseService = null)
    {
        $this->repo = $repo ?? new AtRiskRepository();
        $this->courseService = $courseService ?? new CourseService(new CourseRepository());

        $cfgPath = dirname(__DIR__, 2) . '/config/at_risk.php';
        $loaded = is_file($cfgPath) ? require $cfgPath : [];
        $this->config = is_array($loaded) ? $loaded : [
            'inactive_days' => 7,
            'late_submissions_min' => 3,
            'score_drop_min' => 15.0,
            'low_avg_threshold' => 60.0,
        ];
    }

    /**
     * @param array<string, mixed> $user
     * @return array<int, array<string, mixed>>
     */
    public function getCourseAtRiskStudents(int $courseId, array $user): array
    {
        $this->courseService->requireCourseOwner($courseId, $user);
        $signals = $this->repo->getEnrolledStudentsSignalsForCourse($courseId);
        return $this->evaluateSignals($signals);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getLecturerAtRiskStudents(int $lecturerId, int $limit = 6): array
    {
        $signals = $this->repo->getEnrolledStudentsSignalsForLecturer($lecturerId);
        return array_slice($this->evaluateSignals($signals), 0, $limit);
    }

    /**
     * @param array<int, array<string, mixed>> $signals
     * @return array<int, array<string, mixed>>
     */
    private function evaluateSignals(array $signals): array
    {
        $inactiveDays = (int) ($this->config['inactive_days'] ?? 7);
        $lateMin = (int) ($this->config['late_submissions_min'] ?? 3);
        $dropMin = (float) ($this->config['score_drop_min'] ?? 15.0);
        $lowAvg = (float) ($this->config['low_avg_threshold'] ?? 60.0);

        $now = DateTimeHelper::now();
        $atRisk = [];

        foreach ($signals as $row) {
            $reasons = [];

            if (!empty($row['last_login_at'])) {
                try {
                    $lastLogin = new DateTimeImmutable((string) $row['last_login_at'], DateTimeHelper::timezone());
                    $daysIdle = (int) floor(($now->getTimestamp() - $lastLogin->getTimestamp()) / 86400);
                    if ($daysIdle >= $inactiveDays) {
                        $reasons[] = "Tidak aktif login {$daysIdle} hari";
                    }
                } catch (\Throwable) {
                    // Abaikan format tanggal tidak valid
                }
            }

            $lateCount = (int) ($row['late_count'] ?? 0);
            if ($lateCount >= $lateMin) {
                $reasons[] = "{$lateCount} tugas dikumpulkan terlambat";
            }

            $recentScores = $row['recent_scores'] ?? [];
            if (count($recentScores) === 2) {
                $latest = (float) $recentScores[0];
                $previous = (float) $recentScores[1];
                $drop = $previous - $latest;
                if ($drop >= $dropMin) {
                    $reasons[] = sprintf('Nilai turun %.0f poin (%.0f -> %.0f)', $drop, $previous, $latest);
                }
            }

            $avgScore = $row['avg_submission_score'] !== null ? (float) $row['avg_submission_score'] : null;
            if ($avgScore !== null && $avgScore < $lowAvg) {
                $reasons[] = sprintf('Rata-rata nilai %.1f di bawah %.0f', $avgScore, $lowAvg);
            }

            if ($reasons === []) {
                continue;
            }

            $riskLevel = count($reasons) >= 2 ? 'tinggi' : 'sedang';

            $atRisk[] = [
                'user_id' => (int) $row['user_id'],
                'name' => (string) $row['name'],
                'nim_nip' => (string) $row['nim_nip'],
                'course_id' => (int) $row['course_id'],
                'course_code' => (string) $row['course_code'],
                'course_name' => (string) $row['course_name'],
                'risk_level' => $riskLevel,
                'reasons' => $reasons,
                'last_login_at' => DateTimeHelper::toIso($row['last_login_at'] ?? null),
                'current_avg' => $avgScore,
            ];
        }

        usort($atRisk, static function (array $a, array $b): int {
            $order = ['tinggi' => 0, 'sedang' => 1, 'rendah' => 2];
            $cmp = ($order[$a['risk_level']] ?? 9) <=> ($order[$b['risk_level']] ?? 9);
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcmp($a['name'], $b['name']);
        });

        return $atRisk;
    }
}
