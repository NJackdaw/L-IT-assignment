<?php

declare(strict_types=1);

namespace App\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class OrderItemRequestDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Product code is required.')]
        #[Assert\Length(max: 100)]
        public string $productCode,

        #[Assert\Positive(message: 'Quantity must be greater than zero.')]
        public int $quantity,

        #[Assert\Positive(message: 'Price must be greater than zero.')]
        public float $price,
    ) {
    }
}
