<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class GamificationRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function insertXpEventIgnore(
        int $userId,
        ?int $courseId,
        string $source,
        int $refId,
        int $xp,
        ?string $description
    ): bool {
        $stmt = $this->pdo->prepare(
            'INSERT IGNORE INTO xp_events (user_id, course_id, source, ref_id, xp, description)
             VALUES (:uid, :cid, :src, :rid, :xp, :descr)'
        );
        $stmt->execute([
            'uid' => $userId,
            'cid' => $courseId && $courseId > 0 ? $courseId : null,
            'src' => $source,
            'rid' => $refId,
            'xp' => $xp,
            'descr' => $description,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function getTotalXp(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COALESCE(SUM(xp), 0) FROM xp_events WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRecentXpEvents(int $userId, int $limit = 15): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT xe.id, xe.course_id, xe.source, xe.ref_id, xe.xp, xe.description, xe.created_at,
                    c.code AS course_code, c.name AS course_name
             FROM xp_events xe
             LEFT JOIN courses c ON c.id = xe.course_id
             WHERE xe.user_id = :uid
             ORDER BY xe.created_at DESC, xe.id DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', max(1, min(50, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllBadgesWithUserStatus(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT b.id, b.code, b.name, b.description, b.icon, b.criteria_type, b.criteria_value,
                    ub.awarded_at
             FROM badges b
             LEFT JOIN user_badges ub ON ub.badge_id = b.id AND ub.user_id = :uid
             ORDER BY (ub.awarded_at IS NOT NULL) DESC, b.id ASC'
        );
        $stmt->execute(['uid' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function awardBadgeIgnore(int $userId, int $badgeId): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (:uid, :bid)'
        );
        $stmt->execute([
            'uid' => $userId,
            'bid' => $badgeId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * @return array{
     *   total_xp_events: int,
     *   on_time_submissions: int,
     *   perfect_quizzes: int,
     *   attendance_hadir: int,
     *   attendance_alpa: int
     * }
     */
    public function getUserActivityStats(int $userId): array
    {
        $sql = "SELECT
                    (SELECT COUNT(*) FROM xp_events xe WHERE xe.user_id = :u1) AS total_xp_events,
                    (SELECT COUNT(*) FROM submissions s WHERE s.user_id = :u2 AND s.is_late = 0) AS on_time_submissions,
                    (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.user_id = :u3 AND qa.status IN ('submitted', 'graded') AND qa.score >= 100) AS perfect_quizzes,
                    (SELECT COUNT(*) FROM attendance_records ar WHERE ar.user_id = :u4 AND ar.status = 'hadir') AS attendance_hadir,
                    (SELECT COUNT(*) FROM attendance_records ar2 WHERE ar2.user_id = :u5 AND ar2.status = 'alpa') AS attendance_alpa";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'u1' => $userId,
            'u2' => $userId,
            'u3' => $userId,
            'u4' => $userId,
            'u5' => $userId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'total_xp_events' => (int) ($row['total_xp_events'] ?? 0),
            'on_time_submissions' => (int) ($row['on_time_submissions'] ?? 0),
            'perfect_quizzes' => (int) ($row['perfect_quizzes'] ?? 0),
            'attendance_hadir' => (int) ($row['attendance_hadir'] ?? 0),
            'attendance_alpa' => (int) ($row['attendance_alpa'] ?? 0),
        ];
    }

    /**
     * @return array{leaderboard_anonymous: bool, leaderboard_hidden: bool, data_saver_mode: bool}
     */
    public function getUserSettings(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT leaderboard_anonymous, leaderboard_hidden, data_saver_mode
             FROM user_settings
             WHERE user_id = :uid
             LIMIT 1'
        );
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return [
                'leaderboard_anonymous' => false,
                'leaderboard_hidden' => false,
                'data_saver_mode' => false,
            ];
        }

        return [
            'leaderboard_anonymous' => (bool) $row['leaderboard_anonymous'],
            'leaderboard_hidden' => (bool) $row['leaderboard_hidden'],
            'data_saver_mode' => (bool) $row['data_saver_mode'],
        ];
    }

    /**
     * @param array{leaderboard_anonymous: bool, leaderboard_hidden: bool, data_saver_mode: bool} $settings
     */
    public function upsertUserSettings(int $userId, array $settings): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO user_settings (user_id, leaderboard_anonymous, leaderboard_hidden, data_saver_mode)
             VALUES (:uid, :anon, :hidden, :saver)
             ON DUPLICATE KEY UPDATE
                leaderboard_anonymous = VALUES(leaderboard_anonymous),
                leaderboard_hidden = VALUES(leaderboard_hidden),
                data_saver_mode = VALUES(data_saver_mode)'
        );
        $stmt->execute([
            'uid' => $userId,
            'anon' => $settings['leaderboard_anonymous'] ? 1 : 0,
            'hidden' => $settings['leaderboard_hidden'] ? 1 : 0,
            'saver' => $settings['data_saver_mode'] ? 1 : 0,
        ]);
    }

    /**
     * Ambil seluruh mahasiswa aktif pada mata kuliah beserta XP kelas, XP total, dan preferensi privasi.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCourseLeaderboardRows(int $courseId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.id AS user_id, u.name, u.nim_nip, u.initials,
                    COALESCE(us.leaderboard_anonymous, 0) AS leaderboard_anonymous,
                    COALESCE(us.leaderboard_hidden, 0) AS leaderboard_hidden,
                    COALESCE((SELECT SUM(xe.xp) FROM xp_events xe WHERE xe.user_id = u.id AND xe.course_id = :cid1), 0) AS course_xp,
                    COALESCE((SELECT SUM(xe2.xp) FROM xp_events xe2 WHERE xe2.user_id = u.id), 0) AS total_xp,
                    (SELECT COUNT(*) FROM user_badges ub WHERE ub.user_id = u.id) AS badges_count,
                    COALESCE(clr.bonus_score, 0) AS bonus_score,
                    clr.note AS reward_note,
                    clr.awarded_at AS reward_awarded_at
             FROM course_enrollments e
             JOIN users u ON u.id = e.student_id
             LEFT JOIN user_settings us ON us.user_id = u.id
             LEFT JOIN course_leaderboard_rewards clr ON clr.course_id = e.course_id AND clr.user_id = u.id
             WHERE e.course_id = :cid2 AND e.status = 'active'
             ORDER BY course_xp DESC, total_xp DESC, u.name ASC"
        );
        $stmt->execute(['cid1' => $courseId, 'cid2' => $courseId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array{xp_attendance: int, xp_submission_base: int, xp_submission_ontime_bonus: int, xp_quiz_complete: int}|null
     */
    public function getCourseRules(int $courseId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT xp_attendance, xp_submission_base, xp_submission_ontime_bonus, xp_quiz_complete
             FROM course_gamification_rules
             WHERE course_id = :cid
             LIMIT 1'
        );
        $stmt->execute(['cid' => $courseId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }

        return [
            'xp_attendance' => (int) $row['xp_attendance'],
            'xp_submission_base' => (int) $row['xp_submission_base'],
            'xp_submission_ontime_bonus' => (int) $row['xp_submission_ontime_bonus'],
            'xp_quiz_complete' => (int) $row['xp_quiz_complete'],
        ];
    }

    /**
     * @param array{xp_attendance: int, xp_submission_base: int, xp_submission_ontime_bonus: int, xp_quiz_complete: int} $rules
     */
    public function upsertCourseRules(int $courseId, array $rules, int $updatedBy): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO course_gamification_rules (
                course_id, xp_attendance, xp_submission_base, xp_submission_ontime_bonus, xp_quiz_complete, updated_by
             ) VALUES (
                :cid, :att, :sub_base, :sub_bonus, :quiz, :uid
             )
             ON DUPLICATE KEY UPDATE
                xp_attendance = VALUES(xp_attendance),
                xp_submission_base = VALUES(xp_submission_base),
                xp_submission_ontime_bonus = VALUES(xp_submission_ontime_bonus),
                xp_quiz_complete = VALUES(xp_quiz_complete),
                updated_by = VALUES(updated_by)'
        );
        $stmt->execute([
            'cid' => $courseId,
            'att' => $rules['xp_attendance'],
            'sub_base' => $rules['xp_submission_base'],
            'sub_bonus' => $rules['xp_submission_ontime_bonus'],
            'quiz' => $rules['xp_quiz_complete'],
            'uid' => $updatedBy,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listCourseBadges(int $courseId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, course_id, code, name, description, icon, criteria_type, criteria_value, created_at
             FROM course_badges
             WHERE course_id = :cid
             ORDER BY id ASC'
        );
        $stmt->execute(['cid' => $courseId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createCourseBadge(int $courseId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO course_badges (course_id, code, name, description, icon, criteria_type, criteria_value)
             VALUES (:cid, :code, :name, :descr, :icon, :ctype, :cval)'
        );
        $stmt->execute([
            'cid' => $courseId,
            'code' => $data['code'],
            'name' => $data['name'],
            'descr' => $data['description'],
            'icon' => $data['icon'],
            'ctype' => $data['criteria_type'],
            'cval' => $data['criteria_value'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function deleteCourseBadge(int $courseId, int $badgeId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM course_badges WHERE id = :id AND course_id = :cid'
        );
        $stmt->execute(['id' => $badgeId, 'cid' => $courseId]);
        return $stmt->rowCount() > 0;
    }

    public function upsertLeaderboardReward(
        int $courseId,
        int $userId,
        float $bonusScore,
        ?int $rankSnapshot,
        ?string $note,
        int $awardedBy,
        string $awardedAtDb
    ): void {
        if ($bonusScore <= 0) {
            $del = $this->pdo->prepare(
                'DELETE FROM course_leaderboard_rewards WHERE course_id = :cid AND user_id = :uid'
            );
            $del->execute(['cid' => $courseId, 'uid' => $userId]);
            return;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO course_leaderboard_rewards (
                course_id, user_id, bonus_score, rank_snapshot, note, awarded_by, awarded_at
             ) VALUES (
                :cid, :uid, :score, :rank_snap, :note, :awarded_by, :awarded_at
             )
             ON DUPLICATE KEY UPDATE
                bonus_score = VALUES(bonus_score),
                rank_snapshot = VALUES(rank_snapshot),
                note = VALUES(note),
                awarded_by = VALUES(awarded_by),
                awarded_at = VALUES(awarded_at)'
        );
        $stmt->execute([
            'cid' => $courseId,
            'uid' => $userId,
            'score' => round($bonusScore, 2),
            'rank_snap' => $rankSnapshot,
            'note' => $note,
            'awarded_by' => $awardedBy,
            'awarded_at' => $awardedAtDb,
        ]);
    }

    public function deleteAttendanceXpEvent(int $userId, int $recordId): void
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM xp_events WHERE user_id = :uid AND source = 'attendance' AND ref_id = :rid"
        );
        $stmt->execute(['uid' => $userId, 'rid' => $recordId]);
    }
}
