<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Book;
use PDO;

final class MySqlBookRepository implements BookRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $id): ?Book
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, isbn, category_id, cover_path FROM books WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }
        $authorMap = $this->loadAuthorIdsByBookIds([(int) $row['id']]);
        return $this->hydrate($row, $authorMap[(int) $row['id']] ?? []);
    }

    public function findByIsbn(string $isbn): ?Book
    {
        $needle = trim($isbn);
        if ($needle === '') {
            return null;
        }
        $stmt = $this->pdo->prepare(
            'SELECT id, title, isbn, category_id, cover_path FROM books WHERE isbn = :isbn LIMIT 1'
        );
        $stmt->execute([':isbn' => $needle]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }
        $authorMap = $this->loadAuthorIdsByBookIds([(int) $row['id']]);
        return $this->hydrate($row, $authorMap[(int) $row['id']] ?? []);
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, title, isbn, category_id, cover_path FROM books ORDER BY id ASC'
        );
        $rows = $stmt->fetchAll();
        if ($rows === []) {
            return [];
        }

        $bookIds = array_map(static fn(array $r): int => (int) $r['id'], $rows);
        $authorMap = $this->loadAuthorIdsByBookIds($bookIds);

        return array_map(
            fn(array $r): Book => $this->hydrate($r, $authorMap[(int) $r['id']] ?? []),
            $rows
        );
    }

    public function save(Book $book): Book
    {
        $ownTx = !$this->pdo->inTransaction();
        if ($ownTx) {
            $this->pdo->beginTransaction();
        }
        try {
            if ($book->id <= 0) {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO books (title, isbn, category_id, cover_path)
                     VALUES (:title, :isbn, :categoryId, :coverPath)'
                );
                $stmt->execute([
                    ':title' => $book->title,
                    ':isbn' => $book->isbn,
                    ':categoryId' => $book->categoryId,
                    ':coverPath' => $book->coverPath,
                ]);
                $book->id = (int) $this->pdo->lastInsertId();
            } else {
                $stmt = $this->pdo->prepare(
                    'UPDATE books
                     SET title = :title, isbn = :isbn, category_id = :categoryId, cover_path = :coverPath
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':id' => $book->id,
                    ':title' => $book->title,
                    ':isbn' => $book->isbn,
                    ':categoryId' => $book->categoryId,
                    ':coverPath' => $book->coverPath,
                ]);
                $del = $this->pdo->prepare('DELETE FROM book_authors WHERE book_id = :bookId');
                $del->execute([':bookId' => $book->id]);
            }

            $authorIds = array_values(array_unique(array_filter(array_map('intval', $book->authorIds), static fn(int $id): bool => $id > 0)));
            if ($authorIds !== []) {
                $ins = $this->pdo->prepare('INSERT INTO book_authors (book_id, author_id) VALUES (:bookId, :authorId)');
                foreach ($authorIds as $authorId) {
                    $ins->execute([
                        ':bookId' => $book->id,
                        ':authorId' => $authorId,
                    ]);
                }
            }

            if ($ownTx) {
                $this->pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($ownTx) {
                try {
                    $this->pdo->rollBack();
                } catch (\Throwable) {
                    // Transaction zaten kapanmışsa yoksay
                }
            }
            throw $e;
        }

        return $book;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM books WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @param int[] $bookIds
     * @return array<int, int[]>
     */
    private function loadAuthorIdsByBookIds(array $bookIds): array
    {
        if ($bookIds === []) {
            return [];
        }
        $placeholders = implode(', ', array_fill(0, count($bookIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT book_id, author_id FROM book_authors WHERE book_id IN ({$placeholders}) ORDER BY author_id ASC"
        );
        $stmt->execute(array_values($bookIds));

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['book_id']][] = (int) $row['author_id'];
        }
        return $map;
    }

    /**
     * @param array<string, mixed> $row
     * @param int[] $authorIds
     */
    private function hydrate(array $row, array $authorIds): Book
    {
        return new Book(
            id: (int) $row['id'],
            title: (string) $row['title'],
            isbn: (string) $row['isbn'],
            categoryId: (int) $row['category_id'],
            coverPath: (string) $row['cover_path'],
            authorIds: $authorIds
        );
    }
}
