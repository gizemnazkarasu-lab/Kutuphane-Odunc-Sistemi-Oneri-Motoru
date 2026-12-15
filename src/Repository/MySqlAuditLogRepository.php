<?php

declare(strict_types=1);

namespace App\Repository;

use DateTimeImmutable;
use PDO;

final class MySqlAuditLogRepository implements AuditLogRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function log(?int $actorId, string $actorName, string $action, string $details): void
    {
        $validActorId = ($actorId !== null && $actorId > 0) ? $actorId : null;
        $stmt = $this->pdo->prepare(
            'INSERT INTO audit_logs (actor_id, actor_name, action, details, created_at)
             VALUES (:actorId, :actorName, :action, :details, :createdAt)'
        );
        $stmt->execute([
            ':actorId' => $validActorId,
            ':actorName' => $actorName,
            ':action' => $action,
            ':details' => $details,
            ':createdAt' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
        ]);
    }

    public function findRecent(int $limit = 25): array
    {
        $limit = max(1, min(200, $limit));
        $stmt = $this->pdo->prepare(
            'SELECT id, actor_id, actor_name, action, details, created_at
             FROM audit_logs ORDER BY id DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [
                'id' => (int) $row['id'],
                'actorId' => $row['actor_id'] !== null ? (int) $row['actor_id'] : null,
                'actorName' => (string) $row['actor_name'],
                'action' => (string) $row['action'],
                'details' => (string) $row['details'],
                'createdAt' => (string) $row['created_at'],
            ];
        }
        return $rows;
    }
}
