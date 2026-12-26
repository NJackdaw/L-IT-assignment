<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Domain\Entity\NotificationLog;
use App\Domain\Entity\Order;
use App\Domain\Notification\OrderNotificationHandlerInterface;
use App\Domain\Repository\NotificationLogRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class WebhookOrderNotificationHandler implements OrderNotificationHandlerInterface
{
    public function __construct(
        private NotificationLogRepositoryInterface $notificationLogRepository,
        #[Autowire(service: 'monolog.logger.notifications')]
        private LoggerInterface $logger,
    ) {
    }

    public function supports(Order $order): bool
    {
        return true;
    }

    public function notify(Order $order): void
    {
        $recipient = 'https://hooks.example.internal/orders';
        $message = sprintf(
            'Webhook event order.created dispatched for Order #%d (total: %s)',
            $order->getId() ?? 0,
            $order->getTotal()->format(),
        );

        $this->logger->info($message, ['channel' => $this->getChannel(), 'orderId' => $order->getId()]);
        $this->notificationLogRepository->save(new NotificationLog(
            order: $order,
            channel: $this->getChannel(),
            recipient: $recipient,
            message: $message,
        ));
    }

    public function getChannel(): string
    {
        return 'webhook';
    }
}
