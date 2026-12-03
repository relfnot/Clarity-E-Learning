<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ReminderRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Tugas & quiz belum dikumpulkan dengan deadline <= N hari ke depan (PRD M8 FR1).
     *
     * @return array{assignments: array<int, array<string, mixed>>, quizzes: array<int, array<string, mixed>>}
     */
    public function findUpcomingTasksForStudent(int $studentId, string $nowDb, string $endDb): array
    {
        $sqlAssignments = "SELECT
                                a.id, a.course_id, c.code AS course_code, c.name AS course_name,
                                a.title, a.deadline
                           FROM assignments a
                           JOIN courses c ON c.id = a.course_id
                           JOIN course_enrollments ce ON ce.course_id = c.id AND ce.student_id = :uid AND ce.status = 'active'
                           LEFT JOIN submissions s ON s.assignment_id = a.id AND s.user_id = :uid_sub
                           WHERE s.id IS NULL
                             AND a.deadline >= :now_dt
                             AND a.deadline <= :end_dt
                           ORDER BY a.deadline ASC";

        $stmtA = $this->pdo->prepare($sqlAssignments);
        $stmtA->execute([
            'uid' => $studentId,
            'uid_sub' => $studentId,
            'now_dt' => $nowDb,
            'end_dt' => $endDb,
        ]);
        $assignments = $stmtA->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $sqlQuizzes = "SELECT
                           q.id, q.course_id, c.code AS course_code, c.name AS course_name,
                           q.title, q.close_at, q.duration_min,
                           (SELECT COUNT(*) FROM quiz_attempts qa
                            WHERE qa.quiz_id = q.id AND qa.user_id = :uid_qa
                              AND qa.status IN ('submitted', 'graded', 'menunggu_penilaian')) AS attempts_used
                       FROM quizzes q
                       JOIN courses c ON c.id = q.course_id
                       JOIN course_enrollments ce ON ce.course_id = c.id AND ce.student_id = :uid AND ce.status = 'active'
                       WHERE q.close_at >= :now_dt
                         AND q.close_at <= :end_dt
                       HAVING attempts_used = 0
                       ORDER BY q.close_at ASC";

        $stmtQ = $this->pdo->prepare($sqlQuizzes);
        $stmtQ->execute([
            'uid_qa' => $studentId,
            'uid' => $studentId,
            'now_dt' => $nowDb,
            'end_dt' => $endDb,
        ]);
        $quizzes = $stmtQ->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'assignments' => $assignments,
            'quizzes' => $quizzes,
        ];
    }

    /**
     * Cari mahasiswa aktif yang belum mengumpulkan tugas pada rentang window pengingat tertentu
     * dan belum pernah dikirimi pengingat untuk window tersebut.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findUnsubmittedAssignmentsInWindow(string $fromDb, string $toDb, string $windowCode): array
    {
        $sql = "SELECT
                    ce.student_id AS user_id,
                    a.id AS assignment_id,
                    a.course_id,
                    c.code AS course_code,
                    c.name AS course_name,
                    a.title AS assignment_title,
                    a.deadline
                FROM assignments a
                JOIN courses c ON c.id = a.course_id
                JOIN course_enrollments ce ON ce.course_id = a.course_id AND ce.status = 'active'
                LEFT JOIN submissions s ON s.assignment_id = a.id AND s.user_id = ce.student_id
                LEFT JOIN reminder_log rl ON rl.assignment_id = a.id AND rl.user_id = ce.student_id AND rl.window_code = :win
                WHERE s.id IS NULL
                  AND rl.id IS NULL
                  AND a.deadline > :from_dt
                  AND a.deadline <= :to_dt
                ORDER BY a.deadline ASC, a.id ASC, ce.student_id ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'win' => $windowCode,
            'from_dt' => $fromDb,
            'to_dt' => $toDb,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function logSentReminder(int $userId, int $assignmentId, string $windowCode, ?int $notificationId): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT IGNORE INTO reminder_log (user_id, assignment_id, window_code, notification_id)
             VALUES (:uid, :aid, :win, :nid)'
        );
        $stmt->execute([
            'uid' => $userId,
            'aid' => $assignmentId,
            'win' => $windowCode,
            'nid' => $notificationId,
        ]);

        return $stmt->rowCount() > 0;
    }
}
