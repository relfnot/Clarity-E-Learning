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
}
