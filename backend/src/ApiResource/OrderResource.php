<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use App\ApiResource\Input\OrderInput;
use App\Entity\Order;
use App\State\OrderProcessor;
use App\State\OrderProvider;

/**
 * An order as the API returns it. Amounts in grosze; VAT is on the whole net sum, rounded half up.
 */
#[ApiResource(
    shortName: 'Order',
    operations: [
        new GetCollection(
            description: 'Lists the orders, the newest first, with their items.',
            provider: OrderProvider::class,
        ),
        new Post(
            description: 'Places an order and takes its pieces from the stock, both or nothing. 422 for invalid '
            .'items (a product twice, a quantity that is not a positive integer, a product that does not exist), '
            .'409 with type "urn:delta:problem:order.insufficient_stock" when the stock is too low.',
            openapi: new OpenApiOperation(responses: [
                '409' => new OpenApiResponse('Not enough in stock (members: shortages); nothing is saved.'),
            ]),
            input: OrderInput::class,
            processor: OrderProcessor::class,
        ),
    ],
)]
final readonly class OrderResource
{
    /**
     * @param list<OrderItemResource> $items
     */
    public function __construct(
        #[ApiProperty(description: 'Order id.', example: 1)]
        public int $id,
        #[ApiProperty(description: 'When the order was placed.', example: '2026-12-01T12:00:00+01:00')]
        public \DateTimeImmutable $createdAt,
        #[ApiProperty(description: 'VAT rate in percent, as when the order was placed.', example: 23)]
        public int $vatRate,
        #[ApiProperty(description: 'Net total in grosze.', example: 7102)]
        public int $totalNet,
        #[ApiProperty(description: 'Gross total in grosze.', example: 8735)]
        public int $totalGross,
        #[ApiProperty(description: 'The items, in the order they were sent.')]
        public array $items,
    ) {
    }

    public static function fromEntity(Order $order): self
    {
        return new self(
            $order->getId(),
            $order->getCreatedAt(),
            $order->getVatRate(),
            $order->getTotalNet(),
            $order->getTotalGross(),
            array_map(OrderItemResource::fromEntity(...), $order->getItems()),
        );
    }
}
