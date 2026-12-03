<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DateTimeHelper;
use App\Repositories\ReminderRepository;
use DateInterval;
use DateTimeImmutable;

final class ReminderService
{
    private ReminderRepository $repo;
    private NotificationService $notificationService;

    public function __construct(
        ?ReminderRepository $repo = null,
        ?NotificationService $notificationService = null
    ) {
        $this->repo = $repo ?? new ReminderRepository();
        $this->notificationService = $notificationService ?? new NotificationService();
    }

    public static function urgencyLabel(string $urgency): string
    {
        return match ($urgency) {
            'j3' => '≤ 3 Jam',
            'h1' => '≤ 24 Jam',
            'h3' => '≤ 3 Hari',
            default => 'Minggu Ini',
        };
    }

    /**
     * Widget "Tugas Minggu Ini" untuk GET /api/v1/me/upcoming-tasks?days=7 (PRD M8 FR1).
     *
     * @param array<string, mixed> $user
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function getUpcomingTasks(array $user, int $days = 7): array
    {
        $days = max(1, min(30, $days));
        $userId = (int) ($user['id'] ?? 0);

        $tz = DateTimeHelper::timezone();
        $now = DateTimeHelper::now();
        $end = $now->add(new DateInterval('P' . $days . 'D'));

        $raw = $this->repo->findUpcomingTasksForStudent(
            $userId,
            $now->format('Y-m-d H:i:s'),
            $end->format('Y-m-d H:i:s')
        );

        $items = [];
        $countsByUrgency = ['j3' => 0, 'h1' => 0, 'h3' => 0, 'normal' => 0];

        foreach ($raw['assignments'] as $a) {
            $deadlineDb = (string) $a['deadline'];
            $deadlineDt = new DateTimeImmutable($deadlineDb, $tz);
            $hoursRemaining = max(0, (int) ceil(($deadlineDt->getTimestamp() - $now->getTimestamp()) / 3600));
            $urgency = DateTimeHelper::computeUrgency($deadlineDb);
            $countsByUrgency[$urgency]++;

            $items[] = [
                'kind' => 'assignment',
                'id' => (int) $a['id'],
                'course_id' => (int) $a['course_id'],
                'course_code' => (string) $a['course_code'],
                'course_name' => (string) $a['course_name'],
                'title' => (string) $a['title'],
                'deadline' => DateTimeHelper::toIso($deadlineDb),
                'urgency' => $urgency,
                'urgency_label' => self::urgencyLabel($urgency),
                'hours_remaining' => $hoursRemaining,
                'link' => 'assignment.php?course_id=' . (int) $a['course_id'] . '&assignment_id=' . (int) $a['id'],
            ];
        }

        foreach ($raw['quizzes'] as $q) {
            $closeDb = (string) $q['close_at'];
            $closeDt = new DateTimeImmutable($closeDb, $tz);
            $hoursRemaining = max(0, (int) ceil(($closeDt->getTimestamp() - $now->getTimestamp()) / 3600));
            $urgency = DateTimeHelper::computeUrgency($closeDb);
            $countsByUrgency[$urgency]++;

            $items[] = [
                'kind' => 'quiz',
                'id' => (int) $q['id'],
                'course_id' => (int) $q['course_id'],
                'course_code' => (string) $q['course_code'],
                'course_name' => (string) $q['course_name'],
                'title' => (string) $q['title'],
                'deadline' => DateTimeHelper::toIso($closeDb),
                'urgency' => $urgency,
                'urgency_label' => self::urgencyLabel($urgency),
                'hours_remaining' => $hoursRemaining,
                'duration_min' => (int) ($q['duration_min'] ?? 30),
                'link' => 'quiz-intro.php?quiz_id=' . (int) $q['id'],
            ];
        }

        usort($items, static function (array $a, array $b): int {
            return strcmp((string) ($a['deadline'] ?? ''), (string) ($b['deadline'] ?? ''));
        });

        return [
            'items' => $items,
            'meta' => [
                'days' => $days,
                'total' => count($items),
                'by_urgency' => $countsByUrgency,
            ],
        ];
    }

    /**
     * Dispatch pengingat tugas otomatis H-3, H-1, dan H-3 jam secara idempotent (PRD M8 FR2).
     *
     * @return array{sent: int, by_window: array{j3: int, h1: int, h3: int}}
     */
    public function dispatchDueReminders(): array
    {
        $now = DateTimeHelper::now();
        $windows = [
            'j3' => [
                'from' => $now,
                'to' => $now->add(new DateInterval('PT3H')),
                'label' => '3 jam lagi',
            ],
            'h1' => [
                'from' => $now->add(new DateInterval('PT3H')),
                'to' => $now->add(new DateInterval('PT24H')),
                'label' => '1 hari lagi',
            ],
            'h3' => [
                'from' => $now->add(new DateInterval('PT24H')),
                'to' => $now->add(new DateInterval('PT72H')),
                'label' => '3 hari lagi',
            ],
        ];

        $byWindow = ['j3' => 0, 'h1' => 0, 'h3' => 0];
        $totalSent = 0;

        foreach ($windows as $code => $cfg) {
            $candidates = $this->repo->findUnsubmittedAssignmentsInWindow(
                $cfg['from']->format('Y-m-d H:i:s'),
                $cfg['to']->format('Y-m-d H:i:s'),
                $code
            );

            foreach ($candidates as $row) {
                $userId = (int) $row['user_id'];
                $assignmentId = (int) $row['assignment_id'];
                $courseId = (int) $row['course_id'];
                $title = (string) $row['assignment_title'];
                $courseName = (string) $row['course_name'];
                $deadlineFormatted = (new DateTimeImmutable((string) $row['deadline'], DateTimeHelper::timezone()))
                    ->format('d M Y H:i') . ' WIB';

                $notifId = $this->notificationService->send(
                    $userId,
                    'reminder_' . $code,
                    sprintf('Pengingat Tugas (%s): %s', $cfg['label'], $title),
                    sprintf(
                        'Tugas "%s" pada mata kuliah %s akan berakhir pada %s. Segera kumpulkan sebelum tenggat.',
                        $title,
                        $courseName,
                        $deadlineFormatted
                    ),
                    'assignment.php?course_id=' . $courseId . '&assignment_id=' . $assignmentId
                );

                if ($this->repo->logSentReminder($userId, $assignmentId, $code, $notifId)) {
                    $byWindow[$code]++;
                    $totalSent++;
                }
            }
        }

        return [
            'sent' => $totalSent,
            'by_window' => $byWindow,
        ];
    }
}
