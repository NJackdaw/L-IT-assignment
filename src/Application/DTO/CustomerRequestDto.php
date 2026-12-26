<?php

declare(strict_types=1);

namespace App\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CustomerRequestDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Customer email is required.')]
        #[Assert\Email(message: 'Customer email must be a valid email address.')]
        #[Assert\Length(max: 255)]
        public string $email,

        #[Assert\NotBlank(message: 'Customer name is required.')]
        #[Assert\Length(min: 1, max: 255)]
        public string $name,
    ) {
    }
}
