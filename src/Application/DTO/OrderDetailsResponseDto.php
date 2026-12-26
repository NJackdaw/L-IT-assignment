<?php

declare(strict_types=1);

namespace App\Application\DTO;

final readonly class OrderDetailsResponseDto
{
    /**
     * @param array{id: int, email: string, name: string} $customer
     * @param list<array{productCode: string, quantity: int, price: float, subtotal: float}> $items
     */
    public function __construct(
        public int $id,
        public float $total,
        public string $status,
        public string $createdAt,
        public array $customer,
        public array $items,
    ) {
    }
}
