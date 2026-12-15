<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use RuntimeException;

final class DatabaseSeeder
{
    public function __construct(
        private PDO $pdo,
        private string $seedSqlPath
    ) {}

    public function seed(bool $force = false): bool
    {
        if (!$force) {
            $count = (int) $this->pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
            if ($count > 0) {
                return false;
            }
        }

        if (!is_file($this->seedSqlPath) || !is_readable($this->seedSqlPath)) {
            throw new RuntimeException("Seed dosyası bulunamadı: {$this->seedSqlPath}");
        }

        $sql = file_get_contents($this->seedSqlPath);
        if ($sql === false) {
            throw new RuntimeException("Seed dosyası okunamadı: {$this->seedSqlPath}");
        }

        foreach (DatabaseMigrator::splitSqlStatements($sql) as $statement) {
            $this->pdo->exec($statement);
        }

        return true;
    }
}
