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
                    COALESCE(enr.enrolled_count, 0) AS enrolled_count,
                    COALESCE(mtg.meetings_count, 0) AS meetings_count,
                    COALESCE(mat.materials_total, 0) AS materials_total,
                    COALESCE(mac.materials_completed, 0) AS materials_completed,
                    COALESCE(asg.assignments_total, 0) AS assignments_total,
                    COALESCE(sub_u.assignments_submitted, 0) AS assignments_submitted,
                    COALESCE(qz.quizzes_total, 0) AS quizzes_total,
                    COALESCE(qa_u.quizzes_completed, 0) AS quizzes_completed,
                    CASE
                        WHEN sub_u.student_avg_score IS NOT NULL
                            THEN LEAST(100, ROUND(sub_u.student_avg_score + COALESCE(clr.bonus_score, 0), 1))
                        ELSE NULL
                    END AS student_avg_score,
                    sub_c.class_avg_score AS class_avg_score,
                    COALESCE(att.att_attended, 0) AS att_attended,
                    COALESCE(att.att_total, 0) AS att_total
                FROM course_enrollments ce
                JOIN courses c ON c.id = ce.course_id
                JOIN users u ON u.id = c.lecturer_id
                LEFT JOIN (
                    SELECT course_id, COUNT(*) AS enrolled_count
                    FROM course_enrollments
                    WHERE status = 'active'
                    GROUP BY course_id
                ) enr ON enr.course_id = c.id
                LEFT JOIN (
                    SELECT course_id, COUNT(*) AS meetings_count
                    FROM meetings
                    GROUP BY course_id
                ) mtg ON mtg.course_id = c.id
                LEFT JOIN (
                    SELECT course_id, COUNT(*) AS materials_total
                    FROM materials
                    GROUP BY course_id
                ) mat ON mat.course_id = c.id
                LEFT JOIN (
                    SELECT m.course_id, COUNT(DISTINCT ma.material_id) AS materials_completed
                    FROM material_accesses ma
                    JOIN materials m ON m.id = ma.material_id
                    WHERE ma.user_id = :uid_mat
                    GROUP BY m.course_id
                ) mac ON mac.course_id = c.id
                LEFT JOIN (
                    SELECT course_id, COUNT(*) AS assignments_total
                    FROM assignments
                    GROUP BY course_id
                ) asg ON asg.course_id = c.id
                LEFT JOIN (
                    SELECT a.course_id,
                           COUNT(DISTINCT s.assignment_id) AS assignments_submitted,
                           ROUND(AVG(s.score), 1) AS student_avg_score
                    FROM submissions s
                    JOIN assignments a ON a.id = s.assignment_id
                    WHERE s.user_id = :uid_sub
                    GROUP BY a.course_id
                ) sub_u ON sub_u.course_id = c.id
                LEFT JOIN (
                    SELECT a.course_id, ROUND(AVG(s.score), 1) AS class_avg_score
                    FROM submissions s
                    JOIN assignments a ON a.id = s.assignment_id
                    WHERE s.score IS NOT NULL
                    GROUP BY a.course_id
                ) sub_c ON sub_c.course_id = c.id
                LEFT JOIN (
                    SELECT course_id, COUNT(*) AS quizzes_total
                    FROM quizzes
                    GROUP BY course_id
                ) qz ON qz.course_id = c.id
                LEFT JOIN (
                    SELECT q.course_id, COUNT(DISTINCT qa.quiz_id) AS quizzes_completed
                    FROM quiz_attempts qa
                    JOIN quizzes q ON q.id = qa.quiz_id
                    WHERE qa.user_id = :uid_quiz AND qa.status IN ('submitted', 'graded', 'menunggu_penilaian')
                    GROUP BY q.course_id
                ) qa_u ON qa_u.course_id = c.id
                LEFT JOIN (
                    SELECT mt.course_id,
                           SUM(CASE WHEN ar.status IN ('hadir', 'izin', 'sakit') THEN 1 ELSE 0 END) AS att_attended,
                           COUNT(*) AS att_total
                    FROM attendance_records ar
                    JOIN attendance_sessions ats ON ats.id = ar.session_id
                    JOIN meetings mt ON mt.id = ats.meeting_id
                    WHERE ar.user_id = :uid_att
                    GROUP BY mt.course_id
                ) att ON att.course_id = c.id
                LEFT JOIN course_leaderboard_rewards clr ON clr.course_id = c.id AND clr.user_id = :uid_clr
                WHERE ce.student_id = :uid AND ce.status = 'active'
                ORDER BY c.id ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'uid' => $studentId,
            'uid_mat' => $studentId,
            'uid_sub' => $studentId,
            'uid_quiz' => $studentId,
            'uid_att' => $studentId,
            'uid_clr' => $studentId,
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
                    COALESCE(enr.enrolled_count, 0) AS enrolled_count,
                    COALESCE(mtg.meetings_count, 0) AS meetings_count,
                    COALESCE(os.open_sessions_count, 0) AS open_sessions_count,
                    COALESCE(att.att_attended, 0) AS att_attended,
                    COALESCE(att.att_total, 0) AS att_total
                FROM courses c
                LEFT JOIN (
                    SELECT course_id, COUNT(*) AS enrolled_count
                    FROM course_enrollments
                    WHERE status = 'active'
                    GROUP BY course_id
                ) enr ON enr.course_id = c.id
                LEFT JOIN (
                    SELECT course_id, COUNT(*) AS meetings_count
                    FROM meetings
                    GROUP BY course_id
                ) mtg ON mtg.course_id = c.id
                LEFT JOIN (
                    SELECT mt.course_id, COUNT(*) AS open_sessions_count
                    FROM attendance_sessions ats
                    JOIN meetings mt ON mt.id = ats.meeting_id
                    WHERE ats.status = 'open'
                    GROUP BY mt.course_id
                ) os ON os.course_id = c.id
                LEFT JOIN (
                    SELECT mt.course_id,
                           SUM(CASE WHEN ar.status IN ('hadir', 'izin', 'sakit') THEN 1 ELSE 0 END) AS att_attended,
                           COUNT(*) AS att_total
                    FROM attendance_records ar
                    JOIN attendance_sessions ats ON ats.id = ar.session_id
                    JOIN meetings mt ON mt.id = ats.meeting_id
                    GROUP BY mt.course_id
                ) att ON att.course_id = c.id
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
