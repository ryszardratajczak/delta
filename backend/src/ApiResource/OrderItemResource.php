<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\OrderItem;

/**
 * A line of an order as the API returns it, part of OrderResource. Amounts in grosze.
 */
final readonly class OrderItemResource
{
    public function __construct(
        #[ApiProperty(description: 'Product id.', example: 1)]
        public int $productId,
        #[ApiProperty(description: 'Product name.', example: 'MIERNIK UNIWERSALNY KD11297 Kraft&Dele')]
        public string $name,
        #[ApiProperty(description: 'Product SKU.', example: 'KD11297')]
        public string $sku,
        #[ApiProperty(description: 'Pieces.', example: 2)]
        public int $quantity,
        #[ApiProperty(description: 'Net price of a piece when the order was placed, in grosze.', example: 3551)]
        public int $unitNetPrice,
        #[ApiProperty(description: 'quantity × unitNetPrice, in grosze.', example: 7102)]
        public int $lineNet,
    ) {
    }

    public static function fromEntity(OrderItem $item): self
    {
        $product = $item->getProduct();

        return new self(
            $product->getId(),
            $product->getName(),
            $product->getSku(),
            $item->getQuantity(),
            $item->getUnitNetPrice(),
            $item->getLineNet(),
        );
    }
}
