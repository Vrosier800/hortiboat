<?php

namespace App\Service\Reservation;

use Doctrine\DBAL\Connection;

final class ReservationLockService
{
    private const LOCK_KEY = 4262026;

    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function execute(callable $callback): mixed
    {
        return $this->connection->transactional(
            function () use ($callback): mixed {
                $this->connection->executeQuery(
                    'SELECT pg_advisory_xact_lock(?)',
                    [self::LOCK_KEY]
                );

                return $callback();
            }
        );
    }
}