<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DateTimeHelper;
use App\Repositories\GamificationRepository;

final class XpService
{
    private GamificationRepository $repo;
    private NotificationService $notificationService;

    public function __construct(
        ?GamificationRepository $repo = null,
        ?NotificationService $notificationService = null
    ) {
        $this->repo = $repo ?? new GamificationRepository();
        $this->notificationService = $notificationService ?? new NotificationService();
    }

    /**
     * @return array{
     *   xp_rules: array<string, int>,
     *   levels: array<int, array{level: int, title: string, min_xp: int}>
     * }
     */
    public static function config(): array
    {
        static $cached = null;
        if ($cached === null) {
            $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'gamification.php';
            $loaded = is_file($path) ? require $path : [];
            $cached = is_array($loaded) ? $loaded : [];
        }
        return $cached;
    }

    /**
     * Hitung level, gelar, dan progress ke level berikutnya berdasarkan total XP.
     *
     * @return array{
     *   xp_total: int,
     *   level: int,
     *   title: string,
     *   current_level_xp: int,
     *   next_level_xp: int|null,
     *   xp_to_next_level: int,
     *   level_progress_percent: int
     * }
     */
    public static function resolveLevel(int $xpTotal): array
    {
        $xpTotal = max(0, $xpTotal);
        $cfg = self::config();
        $levels = $cfg['levels'] ?? [
            ['level' => 1, 'title' => 'Pemula', 'min_xp' => 0],
        ];

        $current = $levels[0];
        $next = null;

        foreach ($levels as $idx => $lvl) {
            if ($xpTotal >= (int) $lvl['min_xp']) {
                $current = $lvl;
                $next = $levels[$idx + 1] ?? null;
            }
        }

        $currentMin = (int) $current['min_xp'];
        $nextMin = $next !== null ? (int) $next['min_xp'] : null;

        if ($nextMin === null || $nextMin <= $currentMin) {
            $xpToNext = 0;
            $progressPct = 100;
        } else {
            $xpToNext = max(0, $nextMin - $xpTotal);
            $span = $nextMin - $currentMin;
            $progressPct = (int) min(100, max(0, round((($xpTotal - $currentMin) / $span) * 100)));
        }

        return [
            'xp_total' => $xpTotal,
            'level' => (int) $current['level'],
            'title' => (string) $current['title'],
            'current_level_xp' => $currentMin,
            'next_level_xp' => $nextMin,
            'xp_to_next_level' => $xpToNext,
            'level_progress_percent' => $progressPct,
        ];
    }

    /**
     * Berikan XP secara idempotent (unik per user_id + source + ref_id).
     * Keterlambatan tidak pernah mengurangi XP (xp <= 0 diabaikan).
     */
    public function award(
        int $userId,
        int $courseId,
        string $source,
        int $refId,
        int $xp,
        ?string $description = null
    ): bool {
        if ($userId <= 0 || $refId <= 0 || $xp <= 0) {
            return false;
        }

        $desc = $description ?? $this->defaultDescription($source, $xp);
        $inserted = $this->repo->insertXpEventIgnore(
            $userId,
            $courseId > 0 ? $courseId : null,
            $source,
            $refId,
            $xp,
            $desc
        );

        if (!$inserted) {
            return false;
        }

        $this->evaluateAndAwardBadges($userId);
        return true;
    }

    /**
     * Ringkasan singkat gamifikasi untuk dashboard & widget.
     *
     * @return array<string, mixed>
     */
    public function getSummary(int $userId): array
    {
        $xpTotal = $this->repo->getTotalXp($userId);
        $levelInfo = self::resolveLevel($xpTotal);
        $badges = $this->repo->listAllBadgesWithUserStatus($userId);

        $unlockedCount = 0;
        foreach ($badges as $b) {
            if ($b['awarded_at'] !== null) {
                $unlockedCount++;
            }
        }

        return $levelInfo + [
            'status' => 'active',
            'badges_unlocked_count' => $unlockedCount,
            'badges_total_count' => count($badges),
        ];
    }

    /**
     * Profil lengkap gamifikasi untuk GET /api/v1/me/gamification.
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function getProfile(int $userId, array $user): array
    {
        $this->evaluateAndAwardBadges($userId);

        $xpTotal = $this->repo->getTotalXp($userId);
        $levelInfo = self::resolveLevel($xpTotal);
        $badgesRaw = $this->repo->listAllBadgesWithUserStatus($userId);
        $eventsRaw = $this->repo->getRecentXpEvents($userId, 20);
        $cfg = self::config();

        $badges = array_map(static function (array $b): array {
            return [
                'id' => (int) $b['id'],
                'code' => (string) $b['code'],
                'name' => (string) $b['name'],
                'description' => (string) $b['description'],
                'icon' => (string) ($b['icon'] ?? 'award'),
                'criteria_type' => (string) $b['criteria_type'],
                'criteria_value' => (int) $b['criteria_value'],
                'unlocked' => $b['awarded_at'] !== null,
                'awarded_at' => DateTimeHelper::toIso($b['awarded_at'] ?? null),
            ];
        }, $badgesRaw);

        $recentEvents = array_map(static function (array $e): array {
            return [
                'id' => (int) $e['id'],
                'course_id' => $e['course_id'] !== null ? (int) $e['course_id'] : null,
                'course_code' => $e['course_code'] ?? null,
                'course_name' => $e['course_name'] ?? null,
                'source' => (string) $e['source'],
                'ref_id' => (int) $e['ref_id'],
                'xp' => (int) $e['xp'],
                'description' => (string) ($e['description'] ?? ''),
                'created_at' => DateTimeHelper::toIso((string) $e['created_at']),
            ];
        }, $eventsRaw);

        $unlockedCount = count(array_filter($badges, static fn (array $b): bool => $b['unlocked']));

        return [
            'user' => [
                'id' => (int) ($user['id'] ?? $userId),
                'name' => (string) ($user['name'] ?? ''),
                'nim_nip' => (string) ($user['nim_nip'] ?? ($user['nim'] ?? '')),
                'role' => (string) ($user['role'] ?? 'mahasiswa'),
                'initials' => (string) ($user['initials'] ?? 'CL'),
                'program_studi' => $user['program_studi'] ?? null,
                'department' => $user['department'] ?? null,
            ],
            'summary' => $levelInfo + [
                'badges_unlocked_count' => $unlockedCount,
                'badges_total_count' => count($badges),
            ],
            'badges' => $badges,
            'recent_xp_events' => $recentEvents,
            'levels_roadmap' => $cfg['levels'] ?? [],
        ];
    }

    /**
     * @return array<int, string>
     */
    public function evaluateAndAwardBadges(int $userId): array
    {
        $xpTotal = $this->repo->getTotalXp($userId);
        $stats = $this->repo->getUserActivityStats($userId);
        $badges = $this->repo->listAllBadgesWithUserStatus($userId);

        $newlyAwarded = [];
        foreach ($badges as $badge) {
            if ($badge['awarded_at'] !== null) {
                continue;
            }

            $type = (string) $badge['criteria_type'];
            $target = (int) $badge['criteria_value'];
            $qualified = match ($type) {
                'total_xp_events' => $stats['total_xp_events'] >= $target,
                'on_time_submissions' => $stats['on_time_submissions'] >= $target,
                'perfect_quizzes' => $stats['perfect_quizzes'] >= $target,
                'attendance_perfect' => $stats['attendance_hadir'] >= $target && $stats['attendance_alpa'] === 0,
                'xp_total' => $xpTotal >= $target,
                default => false,
            };

            if ($qualified && $this->repo->awardBadgeIgnore($userId, (int) $badge['id'])) {
                $newlyAwarded[] = (string) $badge['code'];
                $this->notificationService->send(
                    $userId,
                    'badge_unlocked',
                    'Badge Baru: ' . (string) $badge['name'],
                    'Selamat! Anda meraih badge "' . (string) $badge['name'] . '" — ' . (string) $badge['description'],
                    'profile.php'
                );
            }
        }

        return $newlyAwarded;
    }

    private function defaultDescription(string $source, int $xp): string
    {
        return match ($source) {
            'assignment_submit' => $xp >= 30
                ? 'Mengumpulkan tugas tepat waktu'
                : 'Mengumpulkan tugas (XP dasar tanpa bonus)',
            'quiz_complete' => 'Menyelesaikan pengerjaan quiz',
            'attendance' => 'Hadir pada sesi presensi',
            default => 'Aktivitas pembelajaran Clarity',
        };
    }
}
