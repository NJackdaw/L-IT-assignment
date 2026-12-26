<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity\Order;
use App\Domain\Notification\OrderNotificationHandlerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final readonly class OrderNotifier
{
    /**
     * @param iterable<OrderNotificationHandlerInterface> $handlers
     */
    public function __construct(
        #[AutowireIterator('app.order_notification_handler')]
        private iterable $handlers,
        #[Autowire(service: 'monolog.logger.notifications')]
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    public function notify(Order $order): void
    {
        foreach ($this->handlers as $handler) {
            if (!$handler->supports($order)) {
                continue;
            }

            try {
                $handler->notify($order);
            } catch (\Throwable $e) {
                $this->logger->error('Order notification handler failed.', [
                    'channel' => $handler->getChannel(),
                    'orderId' => $order->getId(),
                    'exception' => $e->getMessage(),
                ]);
            }
        }
    }
}
