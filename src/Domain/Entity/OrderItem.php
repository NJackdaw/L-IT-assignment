<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Money;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'order_items')]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Order $order = null;

    #[ORM\Column(type: 'string', length: 100)]
    private string $productCode;

    #[ORM\Column(type: 'integer')]
    private int $quantity;

    #[ORM\Column(type: 'bigint')]
    private int $unitPriceCents;

    public function __construct(string $productCode, int $quantity, Money $unitPrice)
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be greater than zero.');
        }

        $this->productCode = trim($productCode);
        $this->quantity = $quantity;
        $this->unitPriceCents = $unitPrice->toCents();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrder(): ?Order
    {
        return $this->order;
    }

    public function setOrder(?Order $order): void
    {
        $this->order = $order;
    }

    public function getProductCode(): string
    {
        return $this->productCode;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getUnitPrice(): Money
    {
        return Money::fromCents($this->unitPriceCents);
    }

    public function getSubtotal(): Money
    {
        return $this->getUnitPrice()->multiply($this->quantity);
    }
}
