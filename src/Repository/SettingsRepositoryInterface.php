<?php

declare(strict_types=1);

namespace App\Repository;

interface SettingsRepositoryInterface
{
    /**
     * @return array<string, mixed>
     */
    public function getAll(): array;

    /**
     * @param array<string, mixed> $settings
     */
    public function saveAll(array $settings): void;
}
