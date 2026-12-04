<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DateTimeHelper;
use App\Core\HttpException;
use App\Repositories\CourseRepository;
use App\Repositories\GamificationRepository;

final class XpService
{
    public const DEFAULT_COURSE_RULES = [
        'xp_attendance' => 15,
        'xp_submission_base' => 10,
        'xp_submission_ontime_bonus' => 20,
        'xp_quiz_complete' => 50,
    ];

    private GamificationRepository $repo;
    private NotificationService $notificationService;
    private CourseService $courseService;

    public function __construct(
        ?GamificationRepository $repo = null,
        ?NotificationService $notificationService = null,
        ?CourseService $courseService = null
    ) {
        $this->repo = $repo ?? new GamificationRepository();
        $this->notificationService = $notificationService ?? new NotificationService();
        $this->courseService = $courseService ?? new CourseService(new CourseRepository());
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

        // Terapkan aturan poin kustom dosen per mata kuliah bila tersedia (PRD M8 FR3 & FR7)
        $effectiveXp = $this->resolveEffectiveXp($courseId, $source, $xp);
        if ($effectiveXp <= 0) {
            return false;
        }

        $desc = $description ?? $this->defaultDescription($source, $effectiveXp);
        $inserted = $this->repo->insertXpEventIgnore(
            $userId,
            $courseId > 0 ? $courseId : null,
            $source,
            $refId,
            $effectiveXp,
            $desc
        );

        if (!$inserted) {
            return false;
        }

        $this->evaluateAndAwardBadges($userId);
        return true;
    }

    private function resolveEffectiveXp(int $courseId, string $source, int $fallbackXp): int
    {
        if ($courseId <= 0) {
            return $fallbackXp;
        }

        try {
            $rules = $this->repo->getCourseRules($courseId);
        } catch (\Throwable) {
            return $fallbackXp;
        }

        if ($rules === null) {
            return $fallbackXp;
        }

        return match ($source) {
            'attendance' => max(0, (int) $rules['xp_attendance']),
            'quiz_complete' => max(0, (int) $rules['xp_quiz_complete']),
            'assignment_submit' => $fallbackXp >= 20
                ? max(0, (int) $rules['xp_submission_base'] + (int) $rules['xp_submission_ontime_bonus'])
                : max(0, (int) $rules['xp_submission_base']),
            default => $fallbackXp,
        };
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
                    'Selamat! Anda meraih badge "' . (string) $badge['name'] . '": ' . (string) $badge['description'],
                    'profile.php'
                );
            }
        }

        return $newlyAwarded;
    }

    private function defaultDescription(string $source, int $xp): string
    {
        return match ($source) {
            'assignment_submit' => $xp >= 20
                ? 'Mengumpulkan tugas tepat waktu'
                : 'Mengumpulkan tugas (XP dasar tanpa bonus)',
            'quiz_complete' => 'Menyelesaikan pengerjaan quiz',
            'attendance' => 'Hadir pada sesi presensi',
            default => 'Aktivitas pembelajaran Clarity',
        };
    }

    /**
     * @return array{leaderboard_anonymous: bool, leaderboard_hidden: bool, data_saver_mode: bool}
     */
    public function getUserSettings(int $userId): array
    {
        return $this->repo->getUserSettings($userId);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{leaderboard_anonymous: bool, leaderboard_hidden: bool, data_saver_mode: bool}
     */
    public function updateUserSettings(int $userId, array $input): array
    {
        $current = $this->repo->getUserSettings($userId);
        $next = [
            'leaderboard_anonymous' => array_key_exists('leaderboard_anonymous', $input)
                ? filter_var($input['leaderboard_anonymous'], FILTER_VALIDATE_BOOLEAN)
                : $current['leaderboard_anonymous'],
            'leaderboard_hidden' => array_key_exists('leaderboard_hidden', $input)
                ? filter_var($input['leaderboard_hidden'], FILTER_VALIDATE_BOOLEAN)
                : $current['leaderboard_hidden'],
            'data_saver_mode' => array_key_exists('data_saver_mode', $input)
                ? filter_var($input['data_saver_mode'], FILTER_VALIDATE_BOOLEAN)
                : $current['data_saver_mode'],
        ];

        $this->repo->upsertUserSettings($userId, $next);
        return $next;
    }

    /**
     * Papan peringkat XP per kelas dengan opsi anonim & sembunyikan (PRD M8 FR6 & Timeline No. 31).
     *
     * @param array<string, mixed> $viewer
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function getCourseLeaderboard(int $courseId, array $viewer): array
    {
        $course = $this->courseService->requireCourseAccess($courseId, $viewer);
        $viewerId = (int) ($viewer['id'] ?? 0);
        $isCourseLecturer = (($viewer['role'] ?? '') === 'dosen') && ((int) ($course['lecturer_id'] ?? 0) === $viewerId);
        $viewerSettings = $this->repo->getUserSettings($viewerId);
        $rows = $this->repo->getCourseLeaderboardRows($courseId);

        $items = [];
        $rank = 0;
        $myEntry = null;

        foreach ($rows as $row) {
            $rowUserId = (int) $row['user_id'];
            $isHidden = (bool) $row['leaderboard_hidden'];
            $isAnon = (bool) $row['leaderboard_anonymous'];
            $isMe = $rowUserId === $viewerId;

            if ($isHidden) {
                continue;
            }

            $rank++;
            $courseXp = (int) $row['course_xp'];
            $totalXp = (int) $row['total_xp'];
            $levelInfo = self::resolveLevel($totalXp);

            // Anonimisasi ketat: sesama mahasiswa tidak melihat identitas asli, sedangkan dosen pengampu melihat untuk pemberian reward nilai
            $maskIdentity = $isAnon && !$isMe && !$isCourseLecturer;
            $entry = [
                'rank' => $rank,
                'user_id' => $maskIdentity ? null : $rowUserId,
                'name' => $maskIdentity ? 'Anonim' : (string) $row['name'],
                'nim_nip' => $maskIdentity ? null : (string) $row['nim_nip'],
                'initials' => $maskIdentity ? 'AN' : (string) ($row['initials'] ?: 'MH'),
                'course_xp' => $courseXp,
                'xp_total' => $totalXp,
                'level' => $levelInfo['level'],
                'title' => $levelInfo['title'],
                'badges_count' => (int) $row['badges_count'],
                'bonus_score' => round((float) ($row['bonus_score'] ?? 0), 2),
                'reward_note' => $maskIdentity ? null : ($row['reward_note'] ?? null),
                'is_anonymous' => $isAnon,
                'is_me' => $isMe,
            ];

            $items[] = $entry;
            if ($isMe) {
                $myEntry = $entry;
            }
        }

        return [
            'items' => $items,
            'meta' => [
                'course_id' => $courseId,
                'course_code' => (string) ($course['code'] ?? ''),
                'course_name' => (string) ($course['name'] ?? ''),
                'total_ranked' => count($items),
                'my_rank' => $myEntry ? $myEntry['rank'] : null,
                'my_settings' => $viewerSettings,
            ],
        ];
    }

    /**
     * Pemberian tambahan nilai akhir oleh dosen sebagai reward peringkat leaderboard.
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function awardLeaderboardRewards(int $courseId, array $user, array $input): array
    {
        $course = $this->courseService->requireCourseOwner($courseId, $user);
        $coursesRepo = new CourseRepository();

        $rawItems = isset($input['rewards']) && is_array($input['rewards'])
            ? $input['rewards']
            : [$input];

        if ($rawItems === []) {
            throw new HttpException('VALIDATION_ERROR', 'Daftar reward leaderboard tidak boleh kosong.', 422);
        }

        $validated = [];
        $errors = [];
        foreach ($rawItems as $idx => $item) {
            if (!is_array($item)) {
                $errors["rewards.{$idx}"][] = 'Format item reward tidak valid.';
                continue;
            }
            $studentId = isset($item['user_id']) && is_numeric($item['user_id']) ? (int) $item['user_id'] : 0;
            if ($studentId <= 0 || !$coursesRepo->isEnrolled($courseId, $studentId)) {
                $errors["rewards.{$idx}.user_id"][] = 'Mahasiswa tidak terdaftar aktif pada mata kuliah ini.';
                continue;
            }
            if (!array_key_exists('bonus_score', $item) || !is_numeric($item['bonus_score'])) {
                $errors["rewards.{$idx}.bonus_score"][] = 'Tambahan nilai wajib berupa angka.';
                continue;
            }
            $bonusScore = round((float) $item['bonus_score'], 2);
            if ($bonusScore < 0 || $bonusScore > 20) {
                $errors["rewards.{$idx}.bonus_score"][] = 'Tambahan nilai harus antara 0 sampai 20 poin.';
                continue;
            }
            $rankSnap = isset($item['rank']) && is_numeric($item['rank']) && (int) $item['rank'] > 0
                ? (int) $item['rank']
                : null;
            $noteRaw = isset($item['note']) ? trim((string) $item['note']) : '';
            $note = $noteRaw !== '' ? mb_substr($noteRaw, 0, 255) : null;

            $validated[] = [
                'user_id' => $studentId,
                'bonus_score' => $bonusScore,
                'rank' => $rankSnap,
                'note' => $note,
            ];
        }

        if ($errors !== []) {
            throw new HttpException('VALIDATION_ERROR', 'Validasi reward nilai leaderboard gagal.', 422, $errors);
        }

        $nowDb = DateTimeHelper::now()->format('Y-m-d H:i:s');
        $awardedBy = (int) ($user['id'] ?? 0);
        foreach ($validated as $row) {
            $this->repo->upsertLeaderboardReward(
                $courseId,
                $row['user_id'],
                $row['bonus_score'],
                $row['rank'],
                $row['note'],
                $awardedBy,
                $nowDb
            );

            if ($row['bonus_score'] > 0) {
                $this->notificationService->send(
                    $row['user_id'],
                    'nilai_keluar',
                    'Reward Nilai Leaderboard: ' . (string) ($course['name'] ?? 'Mata Kuliah'),
                    sprintf(
                        'Selamat! Dosen memberikan tambahan nilai akhir +%.2f poin dari peringkat leaderboard pada %s.',
                        $row['bonus_score'],
                        (string) ($course['name'] ?? 'mata kuliah')
                    ),
                    'grades.php?course_id=' . $courseId
                );
            }
        }

        return $this->getCourseLeaderboard($courseId, $user);
    }

    /**
     * Aturan poin XP & badge pada mata kuliah (Timeline No. 32).
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function getCourseRules(int $courseId, array $user): array
    {
        $this->courseService->requireCourseAccess($courseId, $user);
        $stored = $this->repo->getCourseRules($courseId);
        $rules = $stored ?? self::DEFAULT_COURSE_RULES;

        return $rules + [
            'course_id' => $courseId,
            'is_default' => $stored === null,
            'badges' => $this->formatCourseBadges($this->repo->listCourseBadges($courseId)),
        ];
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function updateCourseRules(int $courseId, array $user, array $input): array
    {
        $this->courseService->requireCourseOwner($courseId, $user);

        $fields = [
            'xp_attendance',
            'xp_submission_base',
            'xp_submission_ontime_bonus',
            'xp_quiz_complete',
        ];
        $errors = [];
        $rules = [];

        foreach ($fields as $f) {
            if (!array_key_exists($f, $input) || !is_numeric($input[$f])) {
                $errors[$f][] = "Field {$f} wajib berupa angka bulat.";
                continue;
            }
            $val = (int) $input[$f];
            if ($val < 0 || $val > 500) {
                $errors[$f][] = "Field {$f} harus berada pada rentang 0 sampai 500 XP.";
                continue;
            }
            $rules[$f] = $val;
        }

        if ($errors !== []) {
            throw new HttpException('VALIDATION_ERROR', 'Validasi aturan poin gamifikasi gagal.', 422, $errors);
        }

        $this->repo->upsertCourseRules($courseId, $rules, (int) $user['id']);

        return $rules + [
            'course_id' => $courseId,
            'is_default' => false,
            'badges' => $this->formatCourseBadges($this->repo->listCourseBadges($courseId)),
        ];
    }

    /**
     * @param array<string, mixed> $user
     * @return array<int, array<string, mixed>>
     */
    public function listCourseBadges(int $courseId, array $user): array
    {
        $this->courseService->requireCourseAccess($courseId, $user);
        return $this->formatCourseBadges($this->repo->listCourseBadges($courseId));
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function createCourseBadge(int $courseId, array $user, array $input): array
    {
        $this->courseService->requireCourseOwner($courseId, $user);

        $name = trim((string) ($input['name'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $icon = trim((string) ($input['icon'] ?? 'award'));
        $criteriaType = trim((string) ($input['criteria_type'] ?? 'on_time_submissions'));
        $criteriaValue = (int) ($input['criteria_value'] ?? 1);

        $allowedIcons = ['sparkles', 'clock', 'trophy', 'check', 'star', 'flame', 'award'];
        $allowedCriteria = ['on_time_submissions', 'perfect_quizzes', 'attendance_perfect', 'xp_total', 'total_xp_events'];

        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'][] = 'Nama badge wajib diisi (maks 100 karakter).';
        }
        if ($description === '' || mb_strlen($description) > 255) {
            $errors['description'][] = 'Deskripsi badge wajib diisi (maks 255 karakter).';
        }
        if (!in_array($icon, $allowedIcons, true)) {
            $icon = 'award';
        }
        if (!in_array($criteriaType, $allowedCriteria, true)) {
            $errors['criteria_type'][] = 'Tipe kriteria tidak valid.';
        }
        if ($criteriaValue < 1 || $criteriaValue > 10000) {
            $errors['criteria_value'][] = 'Target kriteria harus antara 1 sampai 10000.';
        }

        if ($errors !== []) {
            throw new HttpException('VALIDATION_ERROR', 'Validasi badge mata kuliah gagal.', 422, $errors);
        }

        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $name) ?: 'badge');
        $code = mb_substr($slug, 0, 42) . '_' . substr(bin2hex(random_bytes(3)), 0, 6);

        $id = $this->repo->createCourseBadge($courseId, [
            'code' => $code,
            'name' => $name,
            'description' => $description,
            'icon' => $icon,
            'criteria_type' => $criteriaType,
            'criteria_value' => $criteriaValue,
        ]);

        return [
            'id' => $id,
            'course_id' => $courseId,
            'code' => $code,
            'name' => $name,
            'description' => $description,
            'icon' => $icon,
            'criteria_type' => $criteriaType,
            'criteria_value' => $criteriaValue,
        ];
    }

    /**
     * @param array<string, mixed> $user
     */
    public function deleteCourseBadge(int $courseId, int $badgeId, array $user): void
    {
        $this->courseService->requireCourseOwner($courseId, $user);
        if (!$this->repo->deleteCourseBadge($courseId, $badgeId)) {
            throw new HttpException('NOT_FOUND', 'Badge mata kuliah tidak ditemukan.', 404);
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function formatCourseBadges(array $rows): array
    {
        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'course_id' => (int) $r['course_id'],
            'code' => (string) $r['code'],
            'name' => (string) $r['name'],
            'description' => (string) $r['description'],
            'icon' => (string) ($r['icon'] ?? 'award'),
            'criteria_type' => (string) $r['criteria_type'],
            'criteria_value' => (int) $r['criteria_value'],
            'created_at' => DateTimeHelper::toIso((string) ($r['created_at'] ?? '')),
        ], $rows);
    }
}
