<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * An order names products that do not exist.
 */
final class ProductsNotFound extends \RuntimeException
{
    /**
     * @param list<int> $productIds
     */
    public function __construct(public readonly array $productIds)
    {
        parent::__construct(sprintf('No product with id %s.', implode(', ', $productIds)));
    }
}
