<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use RuntimeException;

final class DatabaseMigrator
{
    public function __construct(
        private PDO $pdo,
        private string $migrationsDir
    ) {}

    /**
     * Bekleyen migration dosyalarını sırayla uygular ve uygulanan sürümleri döndürür.
     *
     * @return string[]
     */
    public function migrate(): array
    {
        $this->ensureMigrationsTable();

        if (!is_dir($this->migrationsDir)) {
            throw new RuntimeException("Migration klasörü bulunamadı: {$this->migrationsDir}");
        }

        $files = glob(rtrim($this->migrationsDir, '/') . '/*.sql') ?: [];
        sort($files, SORT_STRING);

        $applied = $this->getAppliedVersions();
        $newlyApplied = [];

        foreach ($files as $file) {
            $version = basename($file);
            if (isset($applied[$version])) {
                continue;
            }

            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new RuntimeException("Migration dosyası okunamadı: {$file}");
            }

            foreach (self::splitSqlStatements($sql) as $statement) {
                $this->pdo->exec($statement);
            }

            $stmt = $this->pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
            $stmt->execute([':version' => $version]);
            $newlyApplied[] = $version;
        }

        return $newlyApplied;
    }

    /**
     * @return array<string, bool>
     */
    public function getAppliedVersions(): array
    {
        $stmt = $this->pdo->query('SELECT version FROM schema_migrations ORDER BY version ASC');
        $rows = $stmt->fetchAll();
        $versions = [];
        foreach ($rows as $row) {
            $versions[(string) $row['version']] = true;
        }
        return $versions;
    }

    private function ensureMigrationsTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version VARCHAR(100) NOT NULL PRIMARY KEY,
                applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /**
     * @return string[]
     */
    public static function splitSqlStatements(string $sql): array
    {
        $lines = preg_split('/\R/', $sql) ?: [];
        $cleanLines = [];
        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if (str_starts_with($trimmed, '--')) {
                continue;
            }
            $cleanLines[] = $line;
        }
        $cleaned = implode("\n", $cleanLines);

        $parts = explode(';', $cleaned);
        $statements = [];
        foreach ($parts as $part) {
            $stmt = trim($part);
            if ($stmt !== '') {
                $statements[] = $stmt;
            }
        }
        return $statements;
    }
}
