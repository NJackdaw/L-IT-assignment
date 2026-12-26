<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Application\Service\OrderNotifier;
use App\Domain\Entity\Customer;
use App\Domain\Entity\Order;
use App\Domain\Entity\OrderItem;
use App\Domain\ValueObject\Money;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class AppFixtures extends Fixture
{
    public function __construct(
        private readonly OrderNotifier $orderNotifier,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $john = new Customer('john@example.com', 'John Doe');
        $jane = new Customer('jane.smith@example.com', 'Jane Smith');

        $manager->persist($john);
        $manager->persist($jane);

        $order1 = new Order($john);
        $order1->addItem(new OrderItem('BOOK-001', 2, Money::fromFloat(15.50)));
        $order1->addItem(new OrderItem('PEN-001', 3, Money::fromFloat(5.00)));
        $manager->persist($order1);

        $order2 = new Order($jane);
        $order2->addItem(new OrderItem('MONITOR-4K', 1, Money::fromFloat(349.99)));
        $order2->addItem(new OrderItem('CABLE-USB-C', 2, Money::fromFloat(12.50)));
        $manager->persist($order2);

        $manager->flush();

        $this->orderNotifier->notify($order1);
        $this->orderNotifier->notify($order2);
    }
}
