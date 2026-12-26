<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\Service\OrderNotifier;
use App\Domain\Entity\Customer;
use App\Domain\Entity\Order;
use App\Domain\Notification\OrderNotificationHandlerInterface;
use PHPUnit\Framework\TestCase;

final class OrderNotifierTest extends TestCase
{
    public function testOnlySupportingHandlersAreTriggered(): void
    {
        $order = new Order(new Customer('john@example.com', 'John Doe'));
        $triggered = [];

        $supporting = new class ($triggered) implements OrderNotificationHandlerInterface {
            /** @param list<string> $triggered */
            public function __construct(private array &$triggered)
            {
            }

            public function supports(Order $order): bool
            {
                return true;
            }

            public function notify(Order $order): void
            {
                $this->triggered[] = $this->getChannel();
            }

            public function getChannel(): string
            {
                return 'email';
            }
        };

        $nonSupporting = new class ($triggered) implements OrderNotificationHandlerInterface {
            /** @param list<string> $triggered */
            public function __construct(private array &$triggered)
            {
            }

            public function supports(Order $order): bool
            {
                return false;
            }

            public function notify(Order $order): void
            {
                $this->triggered[] = $this->getChannel();
            }

            public function getChannel(): string
            {
                return 'vip';
            }
        };

        $notifier = new OrderNotifier([$supporting, $nonSupporting]);
        $notifier->notify($order);

        self::assertSame(['email'], $triggered);
    }

    public function testFailingHandlerDoesNotStopSubsequentHandlers(): void
    {
        $order = new Order(new Customer('john@example.com', 'John Doe'));
        $triggered = [];

        $failing = new class implements OrderNotificationHandlerInterface {
            public function supports(Order $order): bool
            {
                return true;
            }

            public function notify(Order $order): void
            {
                throw new \RuntimeException('SMTP connection timeout');
            }

            public function getChannel(): string
            {
                return 'email';
            }
        };

        $succeeding = new class ($triggered) implements OrderNotificationHandlerInterface {
            /** @param list<string> $triggered */
            public function __construct(private array &$triggered)
            {
            }

            public function supports(Order $order): bool
            {
                return true;
            }

            public function notify(Order $order): void
            {
                $this->triggered[] = $this->getChannel();
            }

            public function getChannel(): string
            {
                return 'webhook';
            }
        };

        $notifier = new OrderNotifier([$failing, $succeeding]);
        $notifier->notify($order);

        self::assertSame(['webhook'], $triggered);
    }
}
