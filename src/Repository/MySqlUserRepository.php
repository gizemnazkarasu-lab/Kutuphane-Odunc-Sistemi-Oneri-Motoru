<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use PDO;

final class MySqlUserRepository implements UserRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $id): ?User
    {
        $sql = 'SELECT id, name, email, password_hash, role, active, member_number FROM users WHERE id = :id LIMIT 1';
        if ($this->pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $needle = mb_strtolower(trim($email));
        if ($needle === '') {
            return null;
        }
        $stmt = $this->pdo->prepare(
            'SELECT id, name, email, password_hash, role, active, member_number
             FROM users WHERE LOWER(email) = :email LIMIT 1'
        );
        $stmt->execute([':email' => $needle]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findByCredential(string $credential): ?User
    {
        $needle = mb_strtolower(trim($credential));
        if ($needle === '') {
            return null;
        }

        // Exact matches first (email, member_number, id, full name)
        $stmt = $this->pdo->prepare(
            'SELECT id, name, email, password_hash, role, active, member_number
             FROM users
             WHERE LOWER(email) = :email
                OR LOWER(member_number) = :memberNo
                OR LOWER(SUBSTRING_INDEX(email, \'@\', 1)) = :emailPrefix
                OR LOWER(name) = :fullName
                OR (:isNumeric = 1 AND id = :numericId)
             ORDER BY id ASC
             LIMIT 1'
        );
        $isNumeric = ctype_digit($needle) ? 1 : 0;
        $stmt->execute([
            ':email' => $needle,
            ':memberNo' => $needle,
            ':emailPrefix' => $needle,
            ':fullName' => $needle,
            ':isNumeric' => $isNumeric,
            ':numericId' => $isNumeric === 1 ? (int) $needle : 0,
        ]);
        $row = $stmt->fetch();
        if (is_array($row)) {
            return $this->hydrate($row);
        }

        // Prefix fallback on name (matches Stage 2 JsonUserRepository behavior)
        $stmt2 = $this->pdo->prepare(
            'SELECT id, name, email, password_hash, role, active, member_number
             FROM users
             WHERE LOWER(name) LIKE :namePrefix
             ORDER BY id ASC
             LIMIT 1'
        );
        $stmt2->execute([':namePrefix' => $needle . '%']);
        $row2 = $stmt2->fetch();
        return is_array($row2) ? $this->hydrate($row2) : null;
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, name, email, password_hash, role, active, member_number FROM users ORDER BY id ASC'
        );
        return array_map(fn(array $r): User => $this->hydrate($r), $stmt->fetchAll());
    }

    public function save(User $user): User
    {
        if ($user->id <= 0) {
            $tempNumber = 'TMP-' . bin2hex(random_bytes(8));
            $stmt = $this->pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role, active, member_number)
                 VALUES (:name, :email, :passwordHash, :role, :active, :memberNumber)'
            );
            $stmt->execute([
                ':name' => $user->name,
                ':email' => $user->email,
                ':passwordHash' => $user->passwordHash,
                ':role' => $user->role,
                ':active' => $user->active ? 1 : 0,
                ':memberNumber' => $tempNumber,
            ]);

            $user->id = (int) $this->pdo->lastInsertId();
            $rolePrefix = match ($user->role) {
                'librarian' => 'GOR',
                'admin' => 'ADM',
                default => 'UYE',
            };
            $user->memberNumber = sprintf('%s-%04d', $rolePrefix, $user->id);

            $upd = $this->pdo->prepare('UPDATE users SET member_number = :memberNumber WHERE id = :id');
            $upd->execute([
                ':memberNumber' => $user->memberNumber,
                ':id' => $user->id,
            ]);
        } else {
            $stmt = $this->pdo->prepare(
                'UPDATE users
                 SET name = :name, email = :email, password_hash = :passwordHash,
                     role = :role, active = :active, member_number = :memberNumber
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $user->id,
                ':name' => $user->name,
                ':email' => $user->email,
                ':passwordHash' => $user->passwordHash,
                ':role' => $user->role,
                ':active' => $user->active ? 1 : 0,
                ':memberNumber' => $user->memberNumber,
            ]);
        }

        return $user;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): User
    {
        return new User(
            id: (int) $row['id'],
            name: (string) $row['name'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            role: (string) $row['role'],
            active: (bool) $row['active'],
            memberNumber: (string) $row['member_number']
        );
    }
}
