<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\NotificationLog;

interface NotificationLogRepositoryInterface
{
    /** @return list<NotificationLog> */
    public function findRecent(int $limit = 30): array;

    public function save(NotificationLog $log): void;
}
