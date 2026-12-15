<?php

declare(strict_types=1);

namespace App\Repository;

interface AuditLogRepositoryInterface
{
    public function log(?int $actorId, string $actorName, string $action, string $details): void;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findRecent(int $limit = 25): array;
}
