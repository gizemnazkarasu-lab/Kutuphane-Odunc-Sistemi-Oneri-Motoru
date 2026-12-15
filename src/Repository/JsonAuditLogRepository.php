<?php

declare(strict_types=1);

namespace App\Repository;

final class JsonAuditLogRepository implements AuditLogRepositoryInterface
{
    public function __construct(private JsonStorage $storage) {}

    public function log(?int $actorId, string $actorName, string $action, string $details): void
    {
        $this->storage->logAudit($actorId ?? 0, $actorName, $action, $details);
    }

    public function findRecent(int $limit = 25): array
    {
        $logs = array_reverse($this->storage->read('audit_logs'));
        return array_slice($logs, 0, max(1, $limit));
    }
}
