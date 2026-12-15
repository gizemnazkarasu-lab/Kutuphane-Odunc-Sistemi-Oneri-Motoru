<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Category;
use PDO;

final class MySqlCategoryRepository implements CategoryRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $id): ?Category
    {
        $stmt = $this->pdo->prepare('SELECT id, name FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? new Category((int) $row['id'], (string) $row['name']) : null;
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT id, name FROM categories ORDER BY id ASC');
        return array_map(
            static fn(array $r): Category => new Category((int) $r['id'], (string) $r['name']),
            $stmt->fetchAll()
        );
    }

    public function save(Category $category): Category
    {
        if ($category->id <= 0) {
            $stmt = $this->pdo->prepare('INSERT INTO categories (name) VALUES (:name)');
            $stmt->execute([':name' => $category->name]);
            $category->id = (int) $this->pdo->lastInsertId();
        } else {
            $stmt = $this->pdo->prepare('UPDATE categories SET name = :name WHERE id = :id');
            $stmt->execute([':id' => $category->id, ':name' => $category->name]);
        }
        return $category;
    }
}
