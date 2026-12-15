<?php

declare(strict_types=1);

namespace App\Repository;

final class JsonSettingsRepository implements SettingsRepositoryInterface
{
    public function __construct(private JsonStorage $storage) {}

    public function getAll(): array
    {
        return $this->storage->readSettings();
    }

    public function saveAll(array $settings): void
    {
        $this->storage->writeSettings($settings);
    }
}
