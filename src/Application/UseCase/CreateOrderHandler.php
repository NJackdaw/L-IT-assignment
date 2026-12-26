<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Application\DTO\CreateOrderRequestDto;
use App\Application\DTO\OrderCreatedResponseDto;
use App\Application\Service\OrderNotifier;
use App\Application\Transaction\TransactionManagerInterface;
use App\Domain\Entity\Customer;
use App\Domain\Entity\Order;
use App\Domain\Entity\OrderItem;
use App\Domain\Repository\CustomerRepositoryInterface;
use App\Domain\Repository\OrderRepositoryInterface;
use App\Domain\ValueObject\Money;

final readonly class CreateOrderHandler
{
    public function __construct(
        private CustomerRepositoryInterface $customerRepository,
        private OrderRepositoryInterface $orderRepository,
        private TransactionManagerInterface $transactionManager,
        private OrderNotifier $orderNotifier,
    ) {
    }

    public function handle(CreateOrderRequestDto $request): OrderCreatedResponseDto
    {
        $order = $this->transactionManager->transactional(function () use ($request): Order {
            $customer = $this->customerRepository->findByEmail($request->customer->email);

            if ($customer === null) {
                $customer = new Customer(
                    email: $request->customer->email,
                    name: $request->customer->name,
                );
                $this->customerRepository->save($customer);
            }

            $order = new Order($customer);

            foreach ($request->items as $itemDto) {
                $order->addItem(new OrderItem(
                    productCode: $itemDto->productCode,
                    quantity: $itemDto->quantity,
                    unitPrice: Money::fromFloat($itemDto->price),
                ));
            }

            $this->orderRepository->save($order);

            return $order;
        });

        $this->orderNotifier->notify($order);

        $orderId = $order->getId();
        if ($orderId === null) {
            throw new \LogicException('Persisted order must have an ID.');
        }

        return new OrderCreatedResponseDto(
            id: $orderId,
            total: $order->getTotal()->toFloat(),
            status: $order->getStatus()->value,
        );
    }
}
