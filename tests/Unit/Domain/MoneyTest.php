<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\ValueObject\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testFloatConversionAvoidsPrecisionErrors(): void
    {
        $price = Money::fromFloat(19.99);
        $total = $price->multiply(3);

        self::assertSame(1999, $price->toCents());
        self::assertSame(5997, $total->toCents());
        self::assertSame(59.97, $total->toFloat());
        self::assertSame('59.97', $total->format());
    }

    public function testAddCombinesAmounts(): void
    {
        $a = Money::fromFloat(15.50);
        $b = Money::fromFloat(5.00);

        $sum = $a->multiply(2)->add($b->multiply(3));

        self::assertSame(4600, $sum->toCents());
        self::assertSame(46.0, $sum->toFloat());
    }

    public function testNegativeAmountThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Money::fromCents(-1);
    }
}
