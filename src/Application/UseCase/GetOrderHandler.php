<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Application\DTO\OrderDetailsResponseDto;
use App\Domain\Entity\OrderItem;
use App\Domain\Exception\OrderNotFoundException;
use App\Domain\Repository\OrderRepositoryInterface;

final readonly class GetOrderHandler
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
    ) {
    }

    public function handle(int $orderId): OrderDetailsResponseDto
    {
        $order = $this->orderRepository->findById($orderId);
        if ($order === null) {
            throw OrderNotFoundException::forId($orderId);
        }

        $customer = $order->getCustomer();
        $customerId = $customer->getId();
        $persistedOrderId = $order->getId();

        if ($customerId === null || $persistedOrderId === null) {
            throw new \LogicException('Persisted entities must have IDs.');
        }

        $items = array_values(array_map(
            static fn (OrderItem $item): array => [
                'productCode' => $item->getProductCode(),
                'quantity' => $item->getQuantity(),
                'price' => $item->getUnitPrice()->toFloat(),
                'subtotal' => $item->getSubtotal()->toFloat(),
            ],
            $order->getItems()->toArray(),
        ));

        return new OrderDetailsResponseDto(
            id: $persistedOrderId,
            total: $order->getTotal()->toFloat(),
            status: $order->getStatus()->value,
            createdAt: $order->getCreatedAt()->format(\DateTimeInterface::ATOM),
            customer: [
                'id' => $customerId,
                'email' => $customer->getEmail(),
                'name' => $customer->getName(),
            ],
            items: $items,
        );
    }
}
