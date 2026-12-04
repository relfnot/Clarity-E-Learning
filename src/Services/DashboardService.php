<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DateTimeHelper;
use App\Repositories\DashboardRepository;

final class DashboardService
{
    private DashboardRepository $repo;
    private XpService $xpService;

    public function __construct(
        ?DashboardRepository $repo = null,
        ?XpService $xpService = null
    ) {
        $this->repo = $repo ?? new DashboardRepository();
        $this->xpService = $xpService ?? new XpService();
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function getStudentDashboard(array $user): array
    {
        $userId = (int) ($user['id'] ?? 0);
        $courseRows = $this->repo->getStudentCoursesWithStats($userId);

        $courses = [];
        $progressSum = 0;

        foreach ($courseRows as $row) {
            $metrics = ProgressService::calculateProgressMetrics([
                'materials_completed' => (int) ($row['materials_completed'] ?? 0),
                'materials_total' => (int) ($row['materials_total'] ?? 0),
                'assignments_submitted' => (int) ($row['assignments_submitted'] ?? 0),
                'assignments_total' => (int) ($row['assignments_total'] ?? 0),
                'quizzes_completed' => (int) ($row['quizzes_completed'] ?? 0),
                'quizzes_total' => (int) ($row['quizzes_total'] ?? 0),
            ]);

            $attTotal = (int) ($row['att_total'] ?? 0);
            $attOk = (int) ($row['att_attended'] ?? 0);
            $attPct = $attTotal > 0 ? round(($attOk / $attTotal) * 100, 1) : null;

            $progressPct = $metrics['overall_progress_percent'];
            $progressSum += $progressPct;

            $courses[] = [
                'id' => (int) $row['id'],
                'code' => (string) $row['code'],
                'name' => (string) $row['name'],
                'description' => (string) ($row['description'] ?? ''),
                'semester' => (string) $row['semester'],
                'credits' => (int) $row['credits'],
                'lecturer_id' => (int) $row['lecturer_id'],
                'lecturer_name' => (string) ($row['lecturer_name'] ?? ''),
                'day' => (string) ($row['day'] ?? '-'),
                'start_time' => isset($row['start_time']) ? substr((string) $row['start_time'], 0, 5) : null,
                'end_time' => isset($row['end_time']) ? substr((string) $row['end_time'], 0, 5) : null,
                'room' => (string) ($row['room'] ?? '-'),
                'enrolled_count' => (int) ($row['enrolled_count'] ?? 0),
                'meetings_count' => (int) ($row['meetings_count'] ?? 0),
                'progress_percent' => $progressPct,
                'progress_breakdown' => $metrics,
                'student_score' => $row['student_avg_score'] !== null ? (float) $row['student_avg_score'] : null,
                'class_average' => $row['class_avg_score'] !== null ? (float) $row['class_avg_score'] : null,
                'attendance_percent' => $attPct,
            ];
        }

        $assignmentRows = $this->repo->getStudentUpcomingAssignments($userId, 8);
        $quizRows = $this->repo->getStudentUpcomingQuizzes($userId, 5);

        $upcomingTasks = [];
        $pendingCount = 0;

        foreach ($assignmentRows as $a) {
            $hasSub = $a['submission_id'] !== null;
            if (!$hasSub) {
                $pendingCount++;
                $status = 'belum';
            } elseif ($a['score'] !== null) {
                $status = 'dinilai';
            } else {
                $status = !empty($a['is_late']) ? 'terlambat' : 'tepat_waktu';
            }

            $upcomingTasks[] = [
                'kind' => 'assignment',
                'id' => (int) $a['id'],
                'course_id' => (int) $a['course_id'],
                'course_code' => (string) $a['course_code'],
                'course_name' => (string) $a['course_name'],
                'title' => (string) $a['title'],
                'deadline' => DateTimeHelper::toIso((string) $a['deadline']),
                'urgency' => DateTimeHelper::computeUrgency((string) $a['deadline']),
                'is_submitted' => $hasSub,
                'status' => $status,
                'score' => $a['score'] !== null ? (float) $a['score'] : null,
                'link' => 'assignment.php?course_id=' . (int) $a['course_id'] . '&assignment_id=' . (int) $a['id'],
            ];
        }

        foreach ($quizRows as $q) {
            $attemptsUsed = (int) ($q['attempts_used'] ?? 0);
            $isDone = $attemptsUsed > 0;
            if (!$isDone) {
                $pendingCount++;
            }
            $upcomingTasks[] = [
                'kind' => 'quiz',
                'id' => (int) $q['id'],
                'course_id' => (int) $q['course_id'],
                'course_code' => (string) $q['course_code'],
                'course_name' => (string) $q['course_name'],
                'title' => (string) $q['title'],
                'deadline' => DateTimeHelper::toIso((string) $q['close_at']),
                'urgency' => DateTimeHelper::computeUrgency((string) $q['close_at']),
                'duration_min' => (int) $q['duration_min'],
                'is_submitted' => $isDone,
                'status' => $isDone ? 'selesai' : 'belum',
                'link' => 'quiz-intro.php?quiz_id=' . (int) $q['id'],
            ];
        }

        usort($upcomingTasks, static function (array $a, array $b): int {
            if ($a['is_submitted'] !== $b['is_submitted']) {
                return $a['is_submitted'] ? 1 : -1;
            }
            return strcmp((string) ($a['deadline'] ?? ''), (string) ($b['deadline'] ?? ''));
        });

        $notifRows = $this->repo->getRecentNotifications($userId, 5);
        $unreadCount = $this->repo->countUnreadNotifications($userId);

        $notifications = array_map(static function (array $n): array {
            return [
                'id' => (int) $n['id'],
                'type' => (string) $n['type'],
                'title' => (string) $n['title'],
                'body' => (string) $n['body'],
                'link' => $n['link'],
                'is_read' => $n['read_at'] !== null,
                'created_at' => DateTimeHelper::toIso((string) $n['created_at']),
            ];
        }, $notifRows);

        $avgProgress = count($courses) > 0 ? (int) round($progressSum / count($courses)) : 0;
        $gamificationSummary = $this->xpService->getSummary($userId);

        $gradeChart = array_values(array_map(static function (array $c): array {
            return [
                'course_id' => $c['id'],
                'course_code' => $c['code'],
                'course_name' => $c['name'],
                'student_score' => $c['student_score'],
                'class_average' => $c['class_average'],
                'progress_percent' => $c['progress_percent'],
            ];
        }, $courses));

        return [
            'user' => $user,
            'gamification' => $gamificationSummary,
            'summary' => [
                'active_courses_count' => count($courses),
                'pending_tasks_count' => $pendingCount,
                'average_progress_percent' => $avgProgress,
            ],
            'courses' => $courses,
            'grade_chart' => $gradeChart,
            'upcoming_tasks' => array_slice($upcomingTasks, 0, 8),
            'unread_notifications_count' => $unreadCount,
            'recent_notifications' => $notifications,
        ];
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function getLecturerDashboard(array $user): array
    {
        $lecturerId = (int) ($user['id'] ?? 0);
        $courseRows = $this->repo->getLecturerCoursesWithStats($lecturerId);
        $counts = $this->repo->getLecturerSummaryCounts($lecturerId);
        $subRows = $this->repo->getLecturerRecentSubmissions($lecturerId, 10);

        $courses = array_map(static function (array $row): array {
            $attTotal = (int) ($row['att_total'] ?? 0);
            $attOk = (int) ($row['att_attended'] ?? 0);
            return [
                'id' => (int) $row['id'],
                'code' => (string) $row['code'],
                'name' => (string) $row['name'],
                'semester' => (string) $row['semester'],
                'credits' => (int) $row['credits'],
                'day' => (string) ($row['day'] ?? '-'),
                'start_time' => isset($row['start_time']) ? substr((string) $row['start_time'], 0, 5) : null,
                'end_time' => isset($row['end_time']) ? substr((string) $row['end_time'], 0, 5) : null,
                'room' => (string) ($row['room'] ?? '-'),
                'enrolled_count' => (int) ($row['enrolled_count'] ?? 0),
                'meetings_count' => (int) ($row['meetings_count'] ?? 0),
                'open_sessions_count' => (int) ($row['open_sessions_count'] ?? 0),
                'attendance_percent' => $attTotal > 0 ? round(($attOk / $attTotal) * 100, 1) : null,
            ];
        }, $courseRows);

        $recentSubmissions = array_map(static function (array $s): array {
            $isGraded = $s['score'] !== null;
            $status = $isGraded ? 'dinilai' : (!empty($s['is_late']) ? 'terlambat' : 'tepat_waktu');
            return [
                'id' => (int) $s['id'],
                'assignment_id' => (int) $s['assignment_id'],
                'course_id' => (int) $s['course_id'],
                'course_code' => (string) $s['course_code'],
                'course_name' => (string) $s['course_name'],
                'assignment_title' => (string) $s['assignment_title'],
                'user_id' => (int) $s['user_id'],
                'student_name' => (string) $s['student_name'],
                'nim_nip' => (string) $s['nim_nip'],
                'initials' => (string) ($s['initials'] ?: 'MH'),
                'submitted_at' => DateTimeHelper::toIso((string) $s['submitted_at']),
                'is_late' => (bool) $s['is_late'],
                'status' => $status,
                'score' => $isGraded ? (float) $s['score'] : null,
                'graded_at' => DateTimeHelper::toIso($s['graded_at'] ?? null),
            ];
        }, $subRows);

        $atRiskStudents = [];
        try {
            $atRiskStudents = (new AtRiskService())->getLecturerAtRiskStudents($lecturerId, 6);
        } catch (\Throwable) {
            $atRiskStudents = [];
        }

        return [
            'lecturer' => $user,
            'summary' => [
                'active_courses_count' => count($courses),
                'total_students' => $counts['total_students'],
                'ungraded_submissions_count' => $counts['ungraded_submissions_count'],
                'open_attendance_sessions_count' => $counts['open_attendance_sessions_count'],
                'at_risk_students_count' => count($atRiskStudents),
            ],
            'courses' => $courses,
            'recent_submissions' => $recentSubmissions,
            'at_risk_students' => $atRiskStudents,
        ];
    }
}
