<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Loan;
use DateTimeImmutable;
use PDO;

final class MySqlLoanRepository implements LoanRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $id): ?Loan
    {
        $sql = 'SELECT id, user_id, copy_id, borrowed_at, due_at, returned_at, renewal_count
                FROM loans WHERE id = :id LIMIT 1';
        if ($this->pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findActiveByCopyId(int $copyId): ?Loan
    {
        $sql = 'SELECT id, user_id, copy_id, borrowed_at, due_at, returned_at, renewal_count
                FROM loans WHERE copy_id = :copyId AND returned_at IS NULL LIMIT 1';
        if ($this->pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':copyId' => $copyId]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, copy_id, borrowed_at, due_at, returned_at, renewal_count
             FROM loans WHERE user_id = :userId ORDER BY id DESC'
        );
        $stmt->execute([':userId' => $userId]);
        return array_map(fn(array $r): Loan => $this->hydrate($r), $stmt->fetchAll());
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, user_id, copy_id, borrowed_at, due_at, returned_at, renewal_count
             FROM loans ORDER BY id DESC'
        );
        return array_map(fn(array $r): Loan => $this->hydrate($r), $stmt->fetchAll());
    }

    public function countActiveByUser(int $userId): int
    {
        if ($this->pdo->inTransaction()) {
            $stmt = $this->pdo->prepare(
                'SELECT id FROM loans WHERE user_id = :userId AND returned_at IS NULL FOR UPDATE'
            );
            $stmt->execute([':userId' => $userId]);
            return count($stmt->fetchAll());
        }

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM loans WHERE user_id = :userId AND returned_at IS NULL'
        );
        $stmt->execute([':userId' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function save(Loan $loan): void
    {
        if ($loan->id <= 0) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO loans (user_id, copy_id, borrowed_at, due_at, returned_at, renewal_count)
                 VALUES (:userId, :copyId, :borrowedAt, :dueAt, :returnedAt, :renewalCount)'
            );
            $stmt->execute([
                ':userId' => $loan->userId,
                ':copyId' => $loan->copyId,
                ':borrowedAt' => $loan->borrowedAt->format('Y-m-d H:i:s'),
                ':dueAt' => $loan->dueAt->format('Y-m-d H:i:s'),
                ':returnedAt' => $loan->returnedAt?->format('Y-m-d H:i:s'),
                ':renewalCount' => $loan->renewalCount,
            ]);
            $loan->id = (int) $this->pdo->lastInsertId();
        } else {
            $stmt = $this->pdo->prepare(
                'UPDATE loans
                 SET user_id = :userId, copy_id = :copyId, borrowed_at = :borrowedAt,
                     due_at = :dueAt, returned_at = :returnedAt, renewal_count = :renewalCount
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $loan->id,
                ':userId' => $loan->userId,
                ':copyId' => $loan->copyId,
                ':borrowedAt' => $loan->borrowedAt->format('Y-m-d H:i:s'),
                ':dueAt' => $loan->dueAt->format('Y-m-d H:i:s'),
                ':returnedAt' => $loan->returnedAt?->format('Y-m-d H:i:s'),
                ':renewalCount' => $loan->renewalCount,
            ]);
        }
    }

    public function hasAnyByBookId(int $bookId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM loans l
             INNER JOIN copies c ON c.id = l.copy_id
             WHERE c.book_id = :bookId
             LIMIT 1'
        );
        $stmt->execute([':bookId' => $bookId]);
        return $stmt->fetchColumn() !== false;
    }

    public function findCoBorrowCounts(int $bookId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c2.book_id AS other_book_id, COUNT(DISTINCT l2.user_id) AS shared_readers
             FROM loans l1
             INNER JOIN copies c1 ON c1.id = l1.copy_id
             INNER JOIN loans l2 ON l2.user_id = l1.user_id
             INNER JOIN copies c2 ON c2.id = l2.copy_id
             WHERE c1.book_id = :bookId1 AND c2.book_id <> :bookId2
             GROUP BY c2.book_id
             ORDER BY shared_readers DESC, c2.book_id ASC'
        );
        $stmt->execute([
            ':bookId1' => $bookId,
            ':bookId2' => $bookId,
        ]);

        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(int) $row['other_book_id']] = (int) $row['shared_readers'];
        }
        return $counts;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Loan
    {
        return new Loan(
            id: (int) $row['id'],
            userId: (int) $row['user_id'],
            copyId: (int) $row['copy_id'],
            borrowedAt: new DateTimeImmutable((string) $row['borrowed_at']),
            dueAt: new DateTimeImmutable((string) $row['due_at']),
            returnedAt: !empty($row['returned_at']) ? new DateTimeImmutable((string) $row['returned_at']) : null,
            renewalCount: (int) $row['renewal_count']
        );
    }
}
