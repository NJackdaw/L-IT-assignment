<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Entity\Order;
use App\Domain\Repository\OrderRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineOrderRepository implements OrderRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function findById(int $id): ?Order
    {
        /** @var Order|null $order */
        $order = $this->entityManager->createQueryBuilder()
            ->select('o', 'c', 'i')
            ->from(Order::class, 'o')
            ->innerJoin('o.customer', 'c')
            ->leftJoin('o.items', 'i')
            ->where('o.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        return $order;
    }

    /** @return list<Order> */
    public function findRecent(int $limit = 20): array
    {
        /** @var list<Order> $orders */
        $orders = $this->entityManager->createQueryBuilder()
            ->select('o', 'c', 'i')
            ->from(Order::class, 'o')
            ->innerJoin('o.customer', 'c')
            ->leftJoin('o.items', 'i')
            ->orderBy('o.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $orders;
    }

    public function save(Order $order): void
    {
        $this->entityManager->persist($order);
        $this->entityManager->flush();
    }
}
