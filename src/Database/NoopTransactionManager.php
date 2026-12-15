<?php

declare(strict_types=1);

namespace App\Database;

final class NoopTransactionManager implements TransactionManagerInterface
{
    public function transactional(callable $callback): mixed
    {
        return $callback();
    }
}
