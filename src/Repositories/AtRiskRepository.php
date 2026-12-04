<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class AtRiskRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getEnrolledStudentsSignalsForCourse(int $courseId): array
    {
        return $this->fetchSignals('c.id = :cid', ['cid' => $courseId]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getEnrolledStudentsSignalsForLecturer(int $lecturerId): array
    {
        return $this->fetchSignals('c.lecturer_id = :lid', ['lid' => $lecturerId]);
    }

    /**
     * @param array<string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    private function fetchSignals(string $whereClause, array $params): array
    {
        $sql = "SELECT
                    ce.course_id,
                    c.code AS course_code,
                    c.name AS course_name,
                    u.id AS user_id,
                    u.name,
                    u.nim_nip,
                    u.last_login_at,
                    COALESCE(sub_stats.late_count, 0) AS late_count,
                    sub_stats.avg_score AS avg_submission_score
                FROM course_enrollments ce
                JOIN courses c ON c.id = ce.course_id
                JOIN users u ON u.id = ce.student_id
                LEFT JOIN (
                    SELECT
                        a.course_id,
                        s.user_id,
                        SUM(CASE WHEN s.is_late = 1 THEN 1 ELSE 0 END) AS late_count,
                        ROUND(AVG(s.score), 1) AS avg_score
                    FROM submissions s
                    JOIN assignments a ON a.id = s.assignment_id
                    GROUP BY a.course_id, s.user_id
                ) sub_stats ON sub_stats.course_id = ce.course_id AND sub_stats.user_id = ce.student_id
                WHERE {$whereClause} AND ce.status = 'active'
                ORDER BY c.id ASC, u.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if ($rows === []) {
            return [];
        }

        // Ambil 2 skor penilaian terakhir per (course_id, user_id) untuk mendeteksi penurunan nilai >= 15 poin
        $scoreSql = "SELECT a.course_id, s.user_id, s.score, s.graded_at, s.submitted_at
                     FROM submissions s
                     JOIN assignments a ON a.id = s.assignment_id
                     JOIN courses c ON c.id = a.course_id
                     WHERE {$whereClause} AND s.score IS NOT NULL
                     ORDER BY COALESCE(s.graded_at, s.submitted_at) DESC, s.id DESC";
        $scoreStmt = $this->pdo->prepare($scoreSql);
        $scoreStmt->execute($params);
        $scoreRows = $scoreStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $recentScores = [];
        foreach ($scoreRows as $sr) {
            $key = (int) $sr['course_id'] . ':' . (int) $sr['user_id'];
            if (!isset($recentScores[$key])) {
                $recentScores[$key] = [];
            }
            if (count($recentScores[$key]) < 2) {
                $recentScores[$key][] = (float) $sr['score'];
            }
        }

        foreach ($rows as &$row) {
            $key = (int) $row['course_id'] . ':' . (int) $row['user_id'];
            $row['recent_scores'] = $recentScores[$key] ?? [];
        }
        unset($row);

        return $rows;
    }
}
