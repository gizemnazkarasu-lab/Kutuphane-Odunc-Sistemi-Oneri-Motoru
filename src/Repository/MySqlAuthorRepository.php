<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Author;
use PDO;

final class MySqlAuthorRepository implements AuthorRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $id): ?Author
    {
        $stmt = $this->pdo->prepare('SELECT id, name FROM authors WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? new Author((int) $row['id'], (string) $row['name']) : null;
    }

    public function findByIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_map('intval', $ids)));
        if ($cleanIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare("SELECT id, name FROM authors WHERE id IN ({$placeholders}) ORDER BY id ASC");
        $stmt->execute($cleanIds);

        return array_map(
            static fn(array $r): Author => new Author((int) $r['id'], (string) $r['name']),
            $stmt->fetchAll()
        );
    }

    public function findByName(string $name): ?Author
    {
        $needle = mb_strtolower(trim($name));
        if ($needle === '') {
            return null;
        }
        $stmt = $this->pdo->prepare('SELECT id, name FROM authors WHERE LOWER(name) = :name LIMIT 1');
        $stmt->execute([':name' => $needle]);
        $row = $stmt->fetch();
        return is_array($row) ? new Author((int) $row['id'], (string) $row['name']) : null;
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT id, name FROM authors ORDER BY id ASC');
        return array_map(
            static fn(array $r): Author => new Author((int) $r['id'], (string) $r['name']),
            $stmt->fetchAll()
        );
    }

    public function save(Author $author): Author
    {
        if ($author->id <= 0) {
            $stmt = $this->pdo->prepare('INSERT INTO authors (name) VALUES (:name)');
            $stmt->execute([':name' => $author->name]);
            $author->id = (int) $this->pdo->lastInsertId();
        } else {
            $stmt = $this->pdo->prepare('UPDATE authors SET name = :name WHERE id = :id');
            $stmt->execute([':id' => $author->id, ':name' => $author->name]);
        }
        return $author;
    }
}
