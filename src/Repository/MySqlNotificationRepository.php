<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Notification;
use DateTimeImmutable;
use PDO;

final class MySqlNotificationRepository implements NotificationRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function save(Notification $notification): void
    {
        if ($notification->id <= 0) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO notifications (user_id, reservation_id, event_key, message, created_at, read_at)
                 VALUES (:userId, :reservationId, :eventKey, :message, :createdAt, :readAt)'
            );
            $stmt->execute([
                ':userId' => $notification->userId,
                ':reservationId' => $notification->reservationId,
                ':eventKey' => $notification->eventKey,
                ':message' => $notification->message,
                ':createdAt' => $notification->createdAt->format('Y-m-d H:i:s'),
                ':readAt' => $notification->readAt?->format('Y-m-d H:i:s'),
            ]);
            $notification->id = (int) $this->pdo->lastInsertId();
        } else {
            $stmt = $this->pdo->prepare(
                'UPDATE notifications
                 SET user_id = :userId, reservation_id = :reservationId, event_key = :eventKey,
                     message = :message, created_at = :createdAt, read_at = :readAt
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $notification->id,
                ':userId' => $notification->userId,
                ':reservationId' => $notification->reservationId,
                ':eventKey' => $notification->eventKey,
                ':message' => $notification->message,
                ':createdAt' => $notification->createdAt->format('Y-m-d H:i:s'),
                ':readAt' => $notification->readAt?->format('Y-m-d H:i:s'),
            ]);
        }
    }

    public function findByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, reservation_id, event_key, message, created_at, read_at
             FROM notifications WHERE user_id = :userId ORDER BY id DESC'
        );
        $stmt->execute([':userId' => $userId]);
        return array_map(fn(array $r): Notification => $this->hydrate($r), $stmt->fetchAll());
    }

    public function findByEventKey(string $eventKey): ?Notification
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, reservation_id, event_key, message, created_at, read_at
             FROM notifications WHERE event_key = :eventKey LIMIT 1'
        );
        $stmt->execute([':eventKey' => $eventKey]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function markAsRead(int $notificationId, int $userId): void
    {
        $now = (new DateTimeImmutable())->format('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'UPDATE notifications SET read_at = :readAt WHERE id = :id AND user_id = :userId'
        );
        $stmt->execute([
            ':readAt' => $now,
            ':id' => $notificationId,
            ':userId' => $userId,
        ]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Notification
    {
        return new Notification(
            id: (int) $row['id'],
            userId: (int) $row['user_id'],
            reservationId: (int) $row['reservation_id'],
            eventKey: (string) $row['event_key'],
            message: (string) $row['message'],
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            readAt: !empty($row['read_at']) ? new DateTimeImmutable((string) $row['read_at']) : null
        );
    }
}
