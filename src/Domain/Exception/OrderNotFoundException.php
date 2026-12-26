<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class OrderNotFoundException extends \RuntimeException
{
    public static function forId(int $id): self
    {
        return new self(sprintf('Order with ID %d was not found.', $id));
    }
}
