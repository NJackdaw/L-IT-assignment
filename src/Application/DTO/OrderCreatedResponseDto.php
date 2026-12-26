<?php

declare(strict_types=1);

namespace App\Application\DTO;

final readonly class OrderCreatedResponseDto
{
    public function __construct(
        public int $id,
        public float $total,
        public string $status,
    ) {
    }
}
