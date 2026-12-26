<?php

declare(strict_types=1);

namespace App\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateOrderRequestDto
{
    /**
     * @param list<OrderItemRequestDto> $items
     */
    public function __construct(
        #[Assert\NotNull(message: 'Customer data is required.')]
        #[Assert\Valid]
        public CustomerRequestDto $customer,

        #[Assert\Count(min: 1, minMessage: 'Order must contain at least one item.')]
        #[Assert\Valid]
        public array $items,
    ) {
    }
}
