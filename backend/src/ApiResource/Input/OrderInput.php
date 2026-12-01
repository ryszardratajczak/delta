<?php

declare(strict_types=1);

namespace App\ApiResource\Input;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * What a client sends to place an order. A wrong type (e.g. "quantity": 1.5 or "2") is refused with 422 before
 * these constraints run (collect_denormalization_errors in api_platform.yaml).
 */
final class OrderInput
{
    /** @var list<OrderItemInput> */
    #[ApiProperty(description: 'The items: each product once.')]
    #[Assert\Count(min: 1, minMessage: 'An order needs at least one item.')]
    #[Assert\Unique(
        message: 'This product is already in the order.',
        normalizer: static function (OrderItemInput $item): int {
            return $item->productId;
        },
        errorPath: 'productId',
    )]
    #[Assert\Valid]
    public array $items = [];
}
