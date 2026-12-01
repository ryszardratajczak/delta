<?php

declare(strict_types=1);

namespace App\ApiResource\Input;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * One item of an order as a client sends it. A missing field stays 0 and is refused as not positive.
 */
final class OrderItemInput
{
    #[ApiProperty(description: 'Product id.', example: 1)]
    #[Assert\Positive]
    public int $productId = 0;

    #[ApiProperty(description: 'Pieces, a positive integer.', example: 2)]
    #[Assert\Positive]
    public int $quantity = 0;
}
