<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Copy;
use PDO;

final class MySqlCopyRepository implements CopyRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $id): ?Copy
    {
        $sql = 'SELECT id, book_id, inventory_code, status FROM copies WHERE id = :id LIMIT 1';
        if ($this->pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findByInventoryCode(string $inventoryCode): ?Copy
    {
        $needle = mb_strtolower(trim($inventoryCode));
        if ($needle === '') {
            return null;
        }
        $stmt = $this->pdo->prepare(
            'SELECT id, book_id, inventory_code, status FROM copies WHERE LOWER(inventory_code) = :code LIMIT 1'
        );
        $stmt->execute([':code' => $needle]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findByBookId(int $bookId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, book_id, inventory_code, status FROM copies WHERE book_id = :bookId ORDER BY id ASC'
        );
        $stmt->execute([':bookId' => $bookId]);
        return array_map(fn(array $r): Copy => $this->hydrate($r), $stmt->fetchAll());
    }

    public function findAvailableByBookId(int $bookId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, book_id, inventory_code, status
             FROM copies WHERE book_id = :bookId AND status = :status ORDER BY id ASC'
        );
        $stmt->execute([
            ':bookId' => $bookId,
            ':status' => Copy::STATUS_AVAILABLE,
        ]);
        return array_map(fn(array $r): Copy => $this->hydrate($r), $stmt->fetchAll());
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT id, book_id, inventory_code, status FROM copies ORDER BY id ASC');
        return array_map(fn(array $r): Copy => $this->hydrate($r), $stmt->fetchAll());
    }

    public function save(Copy $copy): void
    {
        if ($copy->id <= 0) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO copies (book_id, inventory_code, status)
                 VALUES (:bookId, :inventoryCode, :status)'
            );
            $stmt->execute([
                ':bookId' => $copy->bookId,
                ':inventoryCode' => $copy->inventoryCode,
                ':status' => $copy->status,
            ]);
            $copy->id = (int) $this->pdo->lastInsertId();
        } else {
            $stmt = $this->pdo->prepare(
                'UPDATE copies SET book_id = :bookId, inventory_code = :inventoryCode, status = :status WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $copy->id,
                ':bookId' => $copy->bookId,
                ':inventoryCode' => $copy->inventoryCode,
                ':status' => $copy->status,
            ]);
        }
    }

    public function deleteByBookId(int $bookId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM copies WHERE book_id = :bookId');
        $stmt->execute([':bookId' => $bookId]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Copy
    {
        return new Copy(
            id: (int) $row['id'],
            bookId: (int) $row['book_id'],
            inventoryCode: (string) $row['inventory_code'],
            status: (string) $row['status']
        );
    }
}
