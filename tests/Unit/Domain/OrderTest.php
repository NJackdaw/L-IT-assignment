<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\Entity\Customer;
use App\Domain\Entity\Order;
use App\Domain\Entity\OrderItem;
use App\Domain\Enum\OrderStatus;
use App\Domain\ValueObject\Money;
use PHPUnit\Framework\TestCase;

final class OrderTest extends TestCase
{
    public function testOrderCalculatesTotalFromItems(): void
    {
        $customer = new Customer('John@Example.com ', ' John Doe ');
        $order = new Order($customer);

        $order->addItem(new OrderItem('BOOK-001', 2, Money::fromFloat(15.50)));
        $order->addItem(new OrderItem('PEN-001', 3, Money::fromFloat(5.00)));

        self::assertSame('john@example.com', $customer->getEmail());
        self::assertSame('John Doe', $customer->getName());
        self::assertSame(OrderStatus::CREATED, $order->getStatus());
        self::assertSame(4600, $order->getTotal()->toCents());
        self::assertSame(46.0, $order->getTotal()->toFloat());
        self::assertCount(2, $order->getItems());
    }

    public function testOrderItemRejectsZeroQuantity(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new OrderItem('BOOK-001', 0, Money::fromFloat(10.00));
    }
}
