<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Payment;
use DateTimeImmutable;
use PDO;

final class MySqlPaymentRepository implements PaymentRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function findByFineId(int $fineId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, fine_id, amount, paid_at, recorded_by FROM payments WHERE fine_id = :fineId ORDER BY id ASC'
        );
        $stmt->execute([':fineId' => $fineId]);
        return array_map(fn(array $r): Payment => $this->hydrate($r), $stmt->fetchAll());
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT id, fine_id, amount, paid_at, recorded_by FROM payments ORDER BY id DESC');
        return array_map(fn(array $r): Payment => $this->hydrate($r), $stmt->fetchAll());
    }

    public function totalPaidForFine(int $fineId): int
    {
        $sql = 'SELECT amount FROM payments WHERE fine_id = :fineId';
        if ($this->pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':fineId' => $fineId]);

        $total = 0;
        foreach ($stmt->fetchAll() as $row) {
            $total += self::decimalToKurus($row['amount']);
        }
        return $total;
    }

    public function save(Payment $payment): void
    {
        $decimalAmount = self::kurusToDecimal($payment->amountInKurus);
        if ($payment->id <= 0) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO payments (fine_id, amount, paid_at, recorded_by)
                 VALUES (:fineId, :amount, :paidAt, :recordedBy)'
            );
            $stmt->execute([
                ':fineId' => $payment->fineId,
                ':amount' => $decimalAmount,
                ':paidAt' => $payment->paidAt->format('Y-m-d H:i:s'),
                ':recordedBy' => $payment->recordedBy,
            ]);
            $payment->id = (int) $this->pdo->lastInsertId();
        } else {
            $stmt = $this->pdo->prepare(
                'UPDATE payments
                 SET fine_id = :fineId, amount = :amount, paid_at = :paidAt, recorded_by = :recordedBy
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $payment->id,
                ':fineId' => $payment->fineId,
                ':amount' => $decimalAmount,
                ':paidAt' => $payment->paidAt->format('Y-m-d H:i:s'),
                ':recordedBy' => $payment->recordedBy,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Payment
    {
        return new Payment(
            id: (int) $row['id'],
            fineId: (int) $row['fine_id'],
            amountInKurus: self::decimalToKurus($row['amount']),
            paidAt: new DateTimeImmutable((string) $row['paid_at']),
            recordedBy: (int) $row['recorded_by']
        );
    }

    private static function kurusToDecimal(int $kurus): string
    {
        return number_format($kurus / 100, 2, '.', '');
    }

    private static function decimalToKurus(mixed $decimal): int
    {
        $str = trim((string) $decimal);
        if (preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $str, $m)) {
            $sign = $m[1] === '-' ? -1 : 1;
            $tl = (int) $m[2];
            $frac = str_pad(substr($m[3] ?? '', 0, 2), 2, '0', STR_PAD_RIGHT);
            return $sign * ($tl * 100 + (int) $frac);
        }
        return (int) round(((float) $decimal) * 100);
    }
}
