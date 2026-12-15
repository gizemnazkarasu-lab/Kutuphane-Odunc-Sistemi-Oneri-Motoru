<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Reservation;
use DateTimeImmutable;
use PDO;

final class MySqlReservationRepository implements ReservationRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $id): ?Reservation
    {
        $sql = 'SELECT id, user_id, book_id, allocated_copy_id, created_at, allocated_at, expires_at, status
                FROM reservations WHERE id = :id LIMIT 1';
        if ($this->pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, book_id, allocated_copy_id, created_at, allocated_at, expires_at, status
             FROM reservations WHERE user_id = :userId ORDER BY id DESC'
        );
        $stmt->execute([':userId' => $userId]);
        return array_map(fn(array $r): Reservation => $this->hydrate($r), $stmt->fetchAll());
    }

    public function findByBook(int $bookId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, book_id, allocated_copy_id, created_at, allocated_at, expires_at, status
             FROM reservations WHERE book_id = :bookId ORDER BY created_at ASC, id ASC'
        );
        $stmt->execute([':bookId' => $bookId]);
        return array_map(fn(array $r): Reservation => $this->hydrate($r), $stmt->fetchAll());
    }

    public function findActiveByUserAndBook(int $userId, int $bookId): ?Reservation
    {
        $sql = 'SELECT id, user_id, book_id, allocated_copy_id, created_at, allocated_at, expires_at, status
                FROM reservations
                WHERE user_id = :userId AND book_id = :bookId AND status IN (\'waiting\', \'allocated\')
                LIMIT 1';
        if ($this->pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':userId' => $userId,
            ':bookId' => $bookId,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findFirstWaiting(int $bookId): ?Reservation
    {
        $sql = 'SELECT id, user_id, book_id, allocated_copy_id, created_at, allocated_at, expires_at, status
                FROM reservations
                WHERE book_id = :bookId AND status = :status
                ORDER BY created_at ASC, id ASC
                LIMIT 1';
        if ($this->pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':bookId' => $bookId,
            ':status' => Reservation::STATUS_WAITING,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findActiveByCopy(int $copyId): ?Reservation
    {
        $sql = 'SELECT id, user_id, book_id, allocated_copy_id, created_at, allocated_at, expires_at, status
                FROM reservations
                WHERE allocated_copy_id = :copyId AND status = :status
                LIMIT 1';
        if ($this->pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':copyId' => $copyId,
            ':status' => Reservation::STATUS_ALLOCATED,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findExpiredAllocations(?DateTimeImmutable $now = null): array
    {
        $now = $now ?? new DateTimeImmutable();
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, book_id, allocated_copy_id, created_at, allocated_at, expires_at, status
             FROM reservations
             WHERE status = :status AND expires_at IS NOT NULL AND expires_at < :now
             ORDER BY expires_at ASC, id ASC'
        );
        $stmt->execute([
            ':status' => Reservation::STATUS_ALLOCATED,
            ':now' => $now->format('Y-m-d H:i:s'),
        ]);
        return array_map(fn(array $r): Reservation => $this->hydrate($r), $stmt->fetchAll());
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, user_id, book_id, allocated_copy_id, created_at, allocated_at, expires_at, status
             FROM reservations ORDER BY created_at ASC, id ASC'
        );
        return array_map(fn(array $r): Reservation => $this->hydrate($r), $stmt->fetchAll());
    }

    public function save(Reservation $reservation): void
    {
        if ($reservation->id <= 0) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO reservations (user_id, book_id, allocated_copy_id, created_at, allocated_at, expires_at, status)
                 VALUES (:userId, :bookId, :allocatedCopyId, :createdAt, :allocatedAt, :expiresAt, :status)'
            );
            $stmt->execute([
                ':userId' => $reservation->userId,
                ':bookId' => $reservation->bookId,
                ':allocatedCopyId' => $reservation->allocatedCopyId,
                ':createdAt' => $reservation->createdAt->format('Y-m-d H:i:s'),
                ':allocatedAt' => $reservation->allocatedAt?->format('Y-m-d H:i:s'),
                ':expiresAt' => $reservation->expiresAt?->format('Y-m-d H:i:s'),
                ':status' => $reservation->status,
            ]);
            $reservation->id = (int) $this->pdo->lastInsertId();
        } else {
            $stmt = $this->pdo->prepare(
                'UPDATE reservations
                 SET user_id = :userId, book_id = :bookId, allocated_copy_id = :allocatedCopyId,
                     created_at = :createdAt, allocated_at = :allocatedAt, expires_at = :expiresAt, status = :status
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $reservation->id,
                ':userId' => $reservation->userId,
                ':bookId' => $reservation->bookId,
                ':allocatedCopyId' => $reservation->allocatedCopyId,
                ':createdAt' => $reservation->createdAt->format('Y-m-d H:i:s'),
                ':allocatedAt' => $reservation->allocatedAt?->format('Y-m-d H:i:s'),
                ':expiresAt' => $reservation->expiresAt?->format('Y-m-d H:i:s'),
                ':status' => $reservation->status,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Reservation
    {
        return new Reservation(
            id: (int) $row['id'],
            userId: (int) $row['user_id'],
            bookId: (int) $row['book_id'],
            allocatedCopyId: $row['allocated_copy_id'] !== null ? (int) $row['allocated_copy_id'] : null,
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            allocatedAt: !empty($row['allocated_at']) ? new DateTimeImmutable((string) $row['allocated_at']) : null,
            expiresAt: !empty($row['expires_at']) ? new DateTimeImmutable((string) $row['expires_at']) : null,
            status: (string) $row['status']
        );
    }
}
