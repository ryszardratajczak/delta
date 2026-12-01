<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Entity\Product;
use App\State\ProductProvider;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A product as the API returns it. Kept apart from the entity, so a change of the database does not change the API.
 */
#[ApiResource(
    shortName: 'Product',
    operations: [
        new GetCollection(
            description: 'Lists the products, optionally searched by name or SKU.',
            provider: ProductProvider::class,
            parameters: [
                'q' => new QueryParameter(
                    description: 'Text searched in the name or SKU, ignoring case and Polish characters. Exact '
                    .'matches come first, then names or SKUs starting with the text, then the rest. Without it: all '
                    .'products by name.',
                    constraints: [new Assert\Length(max: 255)],
                ),
            ],
        ),
    ],
)]
final readonly class ProductResource
{
    public function __construct(
        #[ApiProperty(description: 'Product id.', example: 1)]
        public int $id,
        #[ApiProperty(description: 'Product name.', example: 'Młotek stalowy 500 g')]
        public string $name,
        #[ApiProperty(description: 'Stock keeping unit, unique.', example: 'MLT-500')]
        public string $sku,
        #[ApiProperty(description: 'Net price in grosze (1299 = 12,99 zł).', example: 2999)]
        public int $netPrice,
        #[ApiProperty(description: 'Pieces in stock.', example: 12)]
        public int $stock,
    ) {
    }

    public static function fromEntity(Product $product): self
    {
        return new self(
            $product->getId(),
            $product->getName(),
            $product->getSku(),
            $product->getNetPrice(),
            $product->getStock(),
        );
    }
}
