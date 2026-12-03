<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class DashboardRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStudentCoursesWithStats(int $studentId): array
    {
        $sql = "SELECT
                    c.id, c.code, c.name, c.description, c.semester, c.credits,
                    c.lecturer_id, u.name AS lecturer_name,
                    c.day, c.start_time, c.end_time, c.room,
                    (SELECT COUNT(*) FROM course_enrollments ce2 WHERE ce2.course_id = c.id AND ce2.status = 'active') AS enrolled_count,
                    (SELECT COUNT(*) FROM meetings mt WHERE mt.course_id = c.id) AS meetings_count,
                    (SELECT COUNT(*) FROM materials m WHERE m.course_id = c.id) AS materials_total,
                    (SELECT COUNT(DISTINCT ma.material_id)
                     FROM material_accesses ma
                     JOIN materials m2 ON m2.id = ma.material_id
                     WHERE m2.course_id = c.id AND ma.user_id = :uid_mat) AS materials_completed,
                    (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id) AS assignments_total,
                    (SELECT COUNT(DISTINCT s.assignment_id)
                     FROM submissions s
                     JOIN assignments a2 ON a2.id = s.assignment_id
                     WHERE a2.course_id = c.id AND s.user_id = :uid_asg) AS assignments_submitted,
                    (SELECT COUNT(*) FROM quizzes q WHERE q.course_id = c.id) AS quizzes_total,
                    (SELECT COUNT(DISTINCT qa.quiz_id)
                     FROM quiz_attempts qa
                     JOIN quizzes q2 ON q2.id = qa.quiz_id
                     WHERE q2.course_id = c.id AND qa.user_id = :uid_quiz AND qa.status IN ('submitted', 'graded', 'menunggu_penilaian')) AS quizzes_completed,
                    (SELECT ROUND(AVG(s2.score), 1)
                     FROM submissions s2
                     JOIN assignments a3 ON a3.id = s2.assignment_id
                     WHERE a3.course_id = c.id AND s2.user_id = :uid_score AND s2.score IS NOT NULL) AS student_avg_score,
                    (SELECT ROUND(AVG(s3.score), 1)
                     FROM submissions s3
                     JOIN assignments a4 ON a4.id = s3.assignment_id
                     WHERE a4.course_id = c.id AND s3.score IS NOT NULL) AS class_avg_score,
                    (SELECT SUM(CASE WHEN ar.status IN ('hadir', 'izin', 'sakit') THEN 1 ELSE 0 END)
                     FROM attendance_records ar
                     JOIN attendance_sessions ats ON ats.id = ar.session_id
                     JOIN meetings mt2 ON mt2.id = ats.meeting_id
                     WHERE mt2.course_id = c.id AND ar.user_id = :uid_att_ok) AS att_attended,
                    (SELECT COUNT(*)
                     FROM attendance_records ar2
                     JOIN attendance_sessions ats2 ON ats2.id = ar2.session_id
                     JOIN meetings mt3 ON mt3.id = ats2.meeting_id
                     WHERE mt3.course_id = c.id AND ar2.user_id = :uid_att_tot) AS att_total
                FROM course_enrollments ce
                JOIN courses c ON c.id = ce.course_id
                JOIN users u ON u.id = c.lecturer_id
                WHERE ce.student_id = :uid AND ce.status = 'active'
                ORDER BY c.id ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'uid' => $studentId,
            'uid_mat' => $studentId,
            'uid_asg' => $studentId,
            'uid_quiz' => $studentId,
            'uid_score' => $studentId,
            'uid_att_ok' => $studentId,
            'uid_att_tot' => $studentId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStudentUpcomingAssignments(int $studentId, int $limit = 8): array
    {
        $sql = "SELECT
                    a.id, a.course_id, c.code AS course_code, c.name AS course_name,
                    a.meeting_id, a.title, a.description, a.deadline,
                    a.accept_file, a.accept_link, a.weight, a.max_score,
                    s.id AS submission_id, s.submitted_at, s.is_late, s.score
                FROM assignments a
                JOIN courses c ON c.id = a.course_id
                JOIN course_enrollments ce ON ce.course_id = c.id AND ce.student_id = :uid AND ce.status = 'active'
                LEFT JOIN submissions s ON s.assignment_id = a.id AND s.user_id = :uid_sub
                ORDER BY (s.id IS NOT NULL) ASC, a.deadline ASC
                LIMIT :lim";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':uid', $studentId, PDO::PARAM_INT);
        $stmt->bindValue(':uid_sub', $studentId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStudentUpcomingQuizzes(int $studentId, int $limit = 5): array
    {
        $sql = "SELECT
                    q.id, q.course_id, c.code AS course_code, c.name AS course_name,
                    q.title, q.open_at, q.close_at, q.duration_min, q.max_attempts,
                    (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.user_id = :uid_cnt AND qa.status IN ('submitted', 'graded', 'menunggu_penilaian')) AS attempts_used
                FROM quizzes q
                JOIN courses c ON c.id = q.course_id
                JOIN course_enrollments ce ON ce.course_id = c.id AND ce.student_id = :uid AND ce.status = 'active'
                ORDER BY q.close_at ASC
                LIMIT :lim";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':uid', $studentId, PDO::PARAM_INT);
        $stmt->bindValue(':uid_cnt', $studentId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRecentNotifications(int $userId, int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, type, title, body, link, read_at, created_at
             FROM notifications
             WHERE user_id = :uid
             ORDER BY created_at DESC, id DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function countUnreadNotifications(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND read_at IS NULL'
        );
        $stmt->execute(['uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getLecturerCoursesWithStats(int $lecturerId): array
    {
        $sql = "SELECT
                    c.id, c.code, c.name, c.semester, c.credits,
                    c.day, c.start_time, c.end_time, c.room,
                    (SELECT COUNT(*) FROM course_enrollments ce WHERE ce.course_id = c.id AND ce.status = 'active') AS enrolled_count,
                    (SELECT COUNT(*) FROM meetings mt WHERE mt.course_id = c.id) AS meetings_count,
                    (SELECT COUNT(*) FROM attendance_sessions ats
                     JOIN meetings mt2 ON mt2.id = ats.meeting_id
                     WHERE mt2.course_id = c.id AND ats.status = 'open') AS open_sessions_count,
                    (SELECT SUM(CASE WHEN ar.status IN ('hadir', 'izin', 'sakit') THEN 1 ELSE 0 END)
                     FROM attendance_records ar
                     JOIN attendance_sessions ats2 ON ats2.id = ar.session_id
                     JOIN meetings mt3 ON mt3.id = ats2.meeting_id
                     WHERE mt3.course_id = c.id) AS att_attended,
                    (SELECT COUNT(*)
                     FROM attendance_records ar2
                     JOIN attendance_sessions ats3 ON ats3.id = ar2.session_id
                     JOIN meetings mt4 ON mt4.id = ats3.meeting_id
                     WHERE mt4.course_id = c.id) AS att_total
                FROM courses c
                WHERE c.lecturer_id = :lid
                ORDER BY c.id ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['lid' => $lecturerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array{total_students: int, ungraded_submissions_count: int, open_attendance_sessions_count: int}
     */
    public function getLecturerSummaryCounts(int $lecturerId): array
    {
        $studentsStmt = $this->pdo->prepare(
            "SELECT COUNT(DISTINCT ce.student_id)
             FROM course_enrollments ce
             JOIN courses c ON c.id = ce.course_id
             WHERE c.lecturer_id = :lid AND ce.status = 'active'"
        );
        $studentsStmt->execute(['lid' => $lecturerId]);
        $totalStudents = (int) $studentsStmt->fetchColumn();

        $ungradedStmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM submissions s
             JOIN assignments a ON a.id = s.assignment_id
             JOIN courses c ON c.id = a.course_id
             WHERE c.lecturer_id = :lid AND s.score IS NULL'
        );
        $ungradedStmt->execute(['lid' => $lecturerId]);
        $ungradedCount = (int) $ungradedStmt->fetchColumn();

        $openSessStmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM attendance_sessions ats
             JOIN meetings m ON m.id = ats.meeting_id
             JOIN courses c ON c.id = m.course_id
             WHERE c.lecturer_id = :lid AND ats.status = 'open'"
        );
        $openSessStmt->execute(['lid' => $lecturerId]);
        $openSessions = (int) $openSessStmt->fetchColumn();

        return [
            'total_students' => $totalStudents,
            'ungraded_submissions_count' => $ungradedCount,
            'open_attendance_sessions_count' => $openSessions,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getLecturerRecentSubmissions(int $lecturerId, int $limit = 10): array
    {
        $sql = "SELECT
                    s.id, s.assignment_id, s.user_id, s.file_name, s.link_url,
                    s.submitted_at, s.is_late, s.score, s.feedback, s.graded_at,
                    u.name AS student_name, u.nim_nip, u.initials,
                    a.title AS assignment_title, a.course_id,
                    c.code AS course_code, c.name AS course_name
                FROM submissions s
                JOIN users u ON u.id = s.user_id
                JOIN assignments a ON a.id = s.assignment_id
                JOIN courses c ON c.id = a.course_id
                WHERE c.lecturer_id = :lid
                ORDER BY (s.score IS NULL) DESC, s.submitted_at DESC
                LIMIT :lim";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':lid', $lecturerId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
