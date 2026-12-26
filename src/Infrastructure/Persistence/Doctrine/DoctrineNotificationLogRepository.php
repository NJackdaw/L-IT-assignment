<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Entity\NotificationLog;
use App\Domain\Repository\NotificationLogRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineNotificationLogRepository implements NotificationLogRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /** @return list<NotificationLog> */
    public function findRecent(int $limit = 30): array
    {
        /** @var list<NotificationLog> $logs */
        $logs = $this->entityManager->createQueryBuilder()
            ->select('n', 'o')
            ->from(NotificationLog::class, 'n')
            ->innerJoin('n.order', 'o')
            ->orderBy('n.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $logs;
    }

    public function save(NotificationLog $log): void
    {
        $this->entityManager->persist($log);
        $this->entityManager->flush();
    }
}
