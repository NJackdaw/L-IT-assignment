<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

final readonly class Money
{
    private function __construct(
        private int $amountInCents,
    ) {
        if ($amountInCents < 0) {
            throw new \InvalidArgumentException('Monetary amount cannot be negative.');
        }
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    public static function fromFloat(float $amount): self
    {
        if ($amount < 0) {
            throw new \InvalidArgumentException('Monetary amount cannot be negative.');
        }

        return new self((int) round($amount * 100, 0, PHP_ROUND_HALF_UP));
    }

    public function add(self $other): self
    {
        return new self($this->amountInCents + $other->amountInCents);
    }

    public function multiply(int $multiplier): self
    {
        if ($multiplier < 0) {
            throw new \InvalidArgumentException('Multiplier cannot be negative.');
        }

        return new self($this->amountInCents * $multiplier);
    }

    public function toCents(): int
    {
        return $this->amountInCents;
    }

    public function toFloat(): float
    {
        return round($this->amountInCents / 100, 2);
    }

    public function format(): string
    {
        return number_format($this->amountInCents / 100, 2, '.', '');
    }
}
