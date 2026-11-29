<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ProgressRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function recordMaterialAccess(int $materialId, int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO material_accesses (material_id, user_id)
             VALUES (:material_id, :user_id)
             ON DUPLICATE KEY UPDATE accessed_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([
            'material_id' => $materialId,
            'user_id' => $userId,
        ]);
    }

    /**
     * @return array{
     *   materials_completed: int,
     *   materials_total: int,
     *   assignments_submitted: int,
     *   assignments_total: int,
     *   quizzes_completed: int,
     *   quizzes_total: int
     * }
     */
    public function getCourseProgressCounts(int $courseId, int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                (SELECT COUNT(*) FROM materials m WHERE m.course_id = :c1) AS materials_total,
                (SELECT COUNT(DISTINCT ma.material_id)
                 FROM material_accesses ma
                 JOIN materials m ON m.id = ma.material_id
                 WHERE m.course_id = :c2 AND ma.user_id = :u1) AS materials_completed,
                (SELECT COUNT(*) FROM assignments a WHERE a.course_id = :c3) AS assignments_total,
                (SELECT COUNT(DISTINCT s.assignment_id)
                 FROM submissions s
                 JOIN assignments a ON a.id = s.assignment_id
                 WHERE a.course_id = :c4 AND s.user_id = :u2) AS assignments_submitted,
                (SELECT COUNT(*) FROM quizzes q WHERE q.course_id = :c5) AS quizzes_total,
                (SELECT COUNT(DISTINCT qa.quiz_id)
                 FROM quiz_attempts qa
                 JOIN quizzes q ON q.id = qa.quiz_id
                 WHERE q.course_id = :c6 AND qa.user_id = :u3
                   AND qa.status IN ('submitted', 'menunggu_penilaian', 'graded')) AS quizzes_completed"
        );
        $stmt->execute([
            'c1' => $courseId,
            'c2' => $courseId,
            'u1' => $userId,
            'c3' => $courseId,
            'c4' => $courseId,
            'u2' => $userId,
            'c5' => $courseId,
            'c6' => $courseId,
            'u3' => $userId,
        ]);
        $row = $stmt->fetch() ?: [];

        return [
            'materials_total' => (int) ($row['materials_total'] ?? 0),
            'materials_completed' => (int) ($row['materials_completed'] ?? 0),
            'assignments_total' => (int) ($row['assignments_total'] ?? 0),
            'assignments_submitted' => (int) ($row['assignments_submitted'] ?? 0),
            'quizzes_total' => (int) ($row['quizzes_total'] ?? 0),
            'quizzes_completed' => (int) ($row['quizzes_completed'] ?? 0),
        ];
    }
}
