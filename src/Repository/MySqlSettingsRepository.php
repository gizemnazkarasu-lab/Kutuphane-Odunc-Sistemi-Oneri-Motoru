<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class MySqlSettingsRepository implements SettingsRepositoryInterface
{
    private const DEFAULTS = [
        'loanDurationDays' => 14,
        'maxActiveLoans' => 5,
        'maxRenewals' => 1,
        'reservationHoldDays' => 3,
        'dailyFineRateInKurus' => 500,
        'maximumFineInKurus' => 10000,
        'finePolicy' => 'calendar',
    ];

    public function __construct(private PDO $pdo) {}

    public function getAll(): array
    {
        $settings = self::DEFAULTS;
        $stmt = $this->pdo->query('SELECT setting_key, setting_value FROM settings');
        foreach ($stmt->fetchAll() as $row) {
            $key = (string) $row['setting_key'];
            $val = (string) $row['setting_value'];
            if (in_array($key, ['loanDurationDays', 'maxActiveLoans', 'maxRenewals', 'reservationHoldDays', 'dailyFineRateInKurus', 'maximumFineInKurus'], true)) {
                $settings[$key] = (int) $val;
            } else {
                $settings[$key] = $val;
            }
        }
        return $settings;
    }

    public function saveAll(array $settings): void
    {
        $merged = array_merge(self::DEFAULTS, $settings);
        $stmt = $this->pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value)
             VALUES (:key, :val)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($merged as $key => $val) {
            $stmt->execute([
                ':key' => (string) $key,
                ':val' => (string) $val,
            ]);
        }
    }
}
