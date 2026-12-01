<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A line of an order: the product, the pieces and the net price of a piece when the order was placed.
 *
 * One line per product in an order (UNIQUE), and a positive quantity (CHECK in the migration).
 */
#[ORM\Entity]
#[ORM\Table(name: 'order_items')]
#[ORM\UniqueConstraint(name: 'uniq_order_items_order_product', columns: ['order_id', 'product_id'])]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'items')]
        #[ORM\JoinColumn(nullable: false)]
        private Order $order,
        #[ORM\ManyToOne(targetEntity: Product::class)]
        #[ORM\JoinColumn(nullable: false)]
        private Product $product,
        #[ORM\Column(type: Types::INTEGER)]
        private int $quantity,
        #[ORM\Column(type: Types::INTEGER)]
        private int $unitNetPrice,
    ) {
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getUnitNetPrice(): int
    {
        return $this->unitNetPrice;
    }

    public function getLineNet(): int
    {
        return $this->quantity * $this->unitNetPrice;
    }
}
