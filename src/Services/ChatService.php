<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DateTimeHelper;
use App\Core\HttpException;
use App\Repositories\ChatRepository;
use App\Repositories\CourseRepository;

final class ChatService
{
    public const MAX_BODY_LENGTH = 1000;
    public const RATE_LIMIT_PER_MINUTE = 20;

    private ChatRepository $chat;
    private CourseService $courseService;

    public function __construct(?ChatRepository $chat = null, ?CourseService $courseService = null)
    {
        $this->chat = $chat ?? new ChatRepository();
        $this->courseService = $courseService ?? new CourseService(new CourseRepository());
    }

    /**
     * @param array<string, mixed> $user
     * @return array<int, array<string, mixed>>
     */
    public function listCourseMessages(int $courseId, array $user, ?int $afterId, ?int $beforeId, int $limit = 50): array
    {
        $this->courseService->requireCourseAccess($courseId, $user);
        $rows = $this->chat->listCourseMessages($courseId, $afterId, $beforeId, $limit);
        return array_map(fn (array $r): array => $this->formatMessage($r), $rows);
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function sendCourseMessage(int $courseId, array $user, string $rawBody): array
    {
        $this->courseService->requireCourseAccess($courseId, $user);
        $body = $this->validateBody($rawBody);
        $senderId = (int) $user['id'];
        $this->enforceRateLimit($senderId);

        $id = $this->chat->createCourseMessage($courseId, $senderId, $body);
        $saved = $this->chat->findById($id);
        return $this->formatMessage($saved ?? []);
    }

    /**
     * @param array<string, mixed> $user
     * @return array<int, array<string, mixed>>
     */
    public function listContacts(array $user, ?string $search = null): array
    {
        $rows = $this->chat->listContacts((int) $user['id'], $search);
        return array_map(static function (array $r): array {
            return [
                'id' => (int) $r['id'],
                'nim_nip' => (string) $r['nim_nip'],
                'name' => (string) $r['name'],
                'email' => (string) $r['email'],
                'role' => (string) $r['role'],
                'program_studi' => $r['program_studi'],
                'department' => $r['department'],
                'initials' => (string) ($r['initials'] ?? 'U'),
            ];
        }, $rows);
    }

    /**
     * @param array<string, mixed> $user
     * @return array<int, array<string, mixed>>
     */
    public function listDirectMessages(int $otherUserId, array $user, ?int $afterId, ?int $beforeId, int $limit = 50): array
    {
        $meId = (int) $user['id'];
        if (!$this->chat->sharesCourse($meId, $otherUserId)) {
            throw new HttpException('FORBIDDEN', 'Anda hanya dapat berkomunikasi dengan pengguna dalam mata kuliah yang sama.', 403);
        }

        $rows = $this->chat->listDirectMessages($meId, $otherUserId, $afterId, $beforeId, $limit);
        return array_map(fn (array $r): array => $this->formatMessage($r), $rows);
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function sendDirectMessage(int $otherUserId, array $user, string $rawBody): array
    {
        $meId = (int) $user['id'];
        if (!$this->chat->sharesCourse($meId, $otherUserId)) {
            throw new HttpException('FORBIDDEN', 'Anda hanya dapat mengirim pesan ke pengguna dalam mata kuliah yang sama.', 403);
        }

        $body = $this->validateBody($rawBody);
        $this->enforceRateLimit($meId);

        $id = $this->chat->createDirectMessage($meId, $otherUserId, $body);
        $saved = $this->chat->findById($id);
        return $this->formatMessage($saved ?? []);
    }

    private function validateBody(string $rawBody): string
    {
        $body = trim($rawBody);
        if ($body === '') {
            throw new HttpException('VALIDATION_ERROR', 'Isi pesan tidak boleh kosong.', 422, ['body' => ['Pesan wajib diisi.']]);
        }
        if (mb_strlen($body) > self::MAX_BODY_LENGTH) {
            throw new HttpException(
                'VALIDATION_ERROR',
                sprintf('Pesan maksimal %d karakter.', self::MAX_BODY_LENGTH),
                422,
                ['body' => [sprintf('Maksimal %d karakter.', self::MAX_BODY_LENGTH)]]
            );
        }
        return $body;
    }

    private function enforceRateLimit(int $senderId): void
    {
        $recent = $this->chat->countRecentMessagesBySender($senderId, 60);
        if ($recent >= self::RATE_LIMIT_PER_MINUTE) {
            throw new HttpException(
                'RATE_LIMITED',
                'Terlalu banyak pesan dalam 1 menit. Tunggu sebentar sebelum mengirim lagi.',
                429
            );
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatMessage(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'course_id' => isset($row['course_id']) && $row['course_id'] !== null ? (int) $row['course_id'] : null,
            'sender_id' => (int) ($row['sender_id'] ?? 0),
            'sender_name' => (string) ($row['sender_name'] ?? ''),
            'sender_nim_nip' => (string) ($row['sender_nim_nip'] ?? ''),
            'sender_role' => (string) ($row['sender_role'] ?? ''),
            'sender_initials' => (string) ($row['sender_initials'] ?? 'U'),
            'recipient_id' => isset($row['recipient_id']) && $row['recipient_id'] !== null ? (int) $row['recipient_id'] : null,
            'body' => (string) ($row['body'] ?? ''),
            'created_at' => DateTimeHelper::toIso((string) ($row['created_at'] ?? '')),
        ];
    }
}
