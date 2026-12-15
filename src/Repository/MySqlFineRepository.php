<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Fine;
use DateTimeImmutable;
use PDO;

final class MySqlFineRepository implements FineRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $id): ?Fine
    {
        $sql = 'SELECT id, loan_id, amount, calculated_at FROM fines WHERE id = :id LIMIT 1';
        if ($this->pdo->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findByLoanId(int $loanId): ?Fine
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, loan_id, amount, calculated_at FROM fines WHERE loan_id = :loanId LIMIT 1'
        );
        $stmt->execute([':loanId' => $loanId]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT id, loan_id, amount, calculated_at FROM fines ORDER BY id DESC');
        return array_map(fn(array $r): Fine => $this->hydrate($r), $stmt->fetchAll());
    }

    public function save(Fine $fine): void
    {
        $decimalAmount = self::kurusToDecimal($fine->amountInKurus);
        if ($fine->id <= 0) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO fines (loan_id, amount, calculated_at)
                 VALUES (:loanId, :amount, :calculatedAt)'
            );
            $stmt->execute([
                ':loanId' => $fine->loanId,
                ':amount' => $decimalAmount,
                ':calculatedAt' => $fine->calculatedAt->format('Y-m-d H:i:s'),
            ]);
            $fine->id = (int) $this->pdo->lastInsertId();
        } else {
            $stmt = $this->pdo->prepare(
                'UPDATE fines SET loan_id = :loanId, amount = :amount, calculated_at = :calculatedAt WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $fine->id,
                ':loanId' => $fine->loanId,
                ':amount' => $decimalAmount,
                ':calculatedAt' => $fine->calculatedAt->format('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Fine
    {
        return new Fine(
            id: (int) $row['id'],
            loanId: (int) $row['loan_id'],
            amountInKurus: self::decimalToKurus($row['amount']),
            calculatedAt: new DateTimeImmutable((string) $row['calculated_at'])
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
