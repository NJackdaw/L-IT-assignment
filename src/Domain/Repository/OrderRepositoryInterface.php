<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Order;

interface OrderRepositoryInterface
{
    public function findById(int $id): ?Order;

    /** @return list<Order> */
    public function findRecent(int $limit = 20): array;

    public function save(Order $order): void;
}
