<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ChatRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function countRecentMessagesBySender(int $senderId, int $windowSeconds = 60): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM messages
             WHERE sender_id = :sender_id
               AND created_at >= (NOW() - INTERVAL :secs SECOND)'
        );
        $stmt->bindValue(':sender_id', $senderId, PDO::PARAM_INT);
        $stmt->bindValue(':secs', $windowSeconds, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function createCourseMessage(int $courseId, int $senderId, string $body): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO messages (course_id, sender_id, recipient_id, body)
             VALUES (:course_id, :sender_id, NULL, :body)'
        );
        $stmt->execute([
            'course_id' => $courseId,
            'sender_id' => $senderId,
            'body' => $body,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function createDirectMessage(int $senderId, int $recipientId, string $body): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO messages (course_id, sender_id, recipient_id, body)
             VALUES (NULL, :sender_id, :recipient_id, :body)'
        );
        $stmt->execute([
            'sender_id' => $senderId,
            'recipient_id' => $recipientId,
            'body' => $body,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $messageId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.id, m.course_id, m.sender_id, m.recipient_id, m.body, m.created_at,
                    u.name AS sender_name, u.nim_nip AS sender_nim_nip, u.role AS sender_role, u.initials AS sender_initials
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             WHERE m.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $messageId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listCourseMessages(int $courseId, ?int $afterId, ?int $beforeId, int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        $params = ['course_id' => $courseId];
        $where = 'm.course_id = :course_id AND m.recipient_id IS NULL';

        if ($afterId !== null && $afterId > 0) {
            $where .= ' AND m.id > :after_id';
            $params['after_id'] = $afterId;
            $order = 'ASC';
        } elseif ($beforeId !== null && $beforeId > 0) {
            $where .= ' AND m.id < :before_id';
            $params['before_id'] = $beforeId;
            $order = 'DESC';
        } else {
            $order = 'DESC';
        }

        $sql = "SELECT m.id, m.course_id, m.sender_id, m.recipient_id, m.body, m.created_at,
                       u.name AS sender_name, u.nim_nip AS sender_nim_nip, u.role AS sender_role, u.initials AS sender_initials
                FROM messages m
                JOIN users u ON u.id = m.sender_id
                WHERE {$where}
                ORDER BY m.id {$order}
                LIMIT {$limit}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll() ?: [];

        if ($order === 'DESC') {
            $rows = array_reverse($rows);
        }
        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listDirectMessages(int $userA, int $userB, ?int $afterId, ?int $beforeId, int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        $params = [
            'a1' => $userA,
            'b1' => $userB,
            'a2' => $userA,
            'b2' => $userB,
        ];
        $where = 'm.course_id IS NULL AND ((m.sender_id = :a1 AND m.recipient_id = :b1) OR (m.sender_id = :b2 AND m.recipient_id = :a2))';

        if ($afterId !== null && $afterId > 0) {
            $where .= ' AND m.id > :after_id';
            $params['after_id'] = $afterId;
            $order = 'ASC';
        } elseif ($beforeId !== null && $beforeId > 0) {
            $where .= ' AND m.id < :before_id';
            $params['before_id'] = $beforeId;
            $order = 'DESC';
        } else {
            $order = 'DESC';
        }

        $sql = "SELECT m.id, m.course_id, m.sender_id, m.recipient_id, m.body, m.created_at,
                       u.name AS sender_name, u.nim_nip AS sender_nim_nip, u.role AS sender_role, u.initials AS sender_initials
                FROM messages m
                JOIN users u ON u.id = m.sender_id
                WHERE {$where}
                ORDER BY m.id {$order}
                LIMIT {$limit}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll() ?: [];

        if ($order === 'DESC') {
            $rows = array_reverse($rows);
        }
        return $rows;
    }

    /**
     * Daftar kontak: seluruh pengguna (dosen/mahasiswa) yang berbagi minimal 1 mata kuliah dengan $userId.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listContacts(int $userId, ?string $search = null): array
    {
        $sql = "SELECT DISTINCT u.id, u.nim_nip, u.name, u.email, u.role, u.program_studi, u.department, u.initials
                FROM users u
                WHERE u.id <> :me
                  AND u.id IN (
                      SELECT c.lecturer_id
                      FROM courses c
                      JOIN course_enrollments e ON e.course_id = c.id
                      WHERE e.student_id = :me1 AND e.status = 'active'
                      UNION
                      SELECT e2.student_id
                      FROM course_enrollments e1
                      JOIN course_enrollments e2 ON e2.course_id = e1.course_id AND e2.status = 'active'
                      WHERE e1.student_id = :me2 AND e1.status = 'active'
                      UNION
                      SELECT e3.student_id
                      FROM courses c2
                      JOIN course_enrollments e3 ON e3.course_id = c2.id
                      WHERE c2.lecturer_id = :me3 AND e3.status = 'active'
                  )";

        $params = [
            'me' => $userId,
            'me1' => $userId,
            'me2' => $userId,
            'me3' => $userId,
        ];

        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (u.name LIKE :q1 OR u.nim_nip LIKE :q2 OR u.email LIKE :q3)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        $sql .= " ORDER BY CASE WHEN u.role = 'dosen' THEN 0 ELSE 1 END, u.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function sharesCourse(int $userA, int $userB): bool
    {
        if ($userA === $userB) {
            return false;
        }
        $contacts = $this->listContacts($userA);
        foreach ($contacts as $c) {
            if ((int) $c['id'] === $userB) {
                return true;
            }
        }
        return false;
    }
}
