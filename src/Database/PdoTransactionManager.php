<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use Throwable;

final class PdoTransactionManager implements TransactionManagerInterface
{
    public function __construct(private PDO $pdo) {}

    public function transactional(callable $callback): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $callback();
        }

        $this->pdo->beginTransaction();
        try {
            $result = $callback();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            try {
                $this->pdo->rollBack();
            } catch (Throwable) {
                // Transaction zaten kapanmışsa yoksay
            }
            throw $e;
        }
    }
}
