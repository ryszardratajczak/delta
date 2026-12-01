<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * An order wants more pieces than the warehouse has, of one product or more.
 */
final class InsufficientStock extends \RuntimeException
{
    /**
     * @param list<array{productId: int, sku: string, requested: int, available: int}> $shortages
     */
    public function __construct(public readonly array $shortages)
    {
        parent::__construct(
            'Not enough in stock: '.implode(
                ', ',
                array_map(
                    static fn (array $shortage): string => sprintf(
                        '%s (requested %d, available %d)',
                        $shortage['sku'],
                        $shortage['requested'],
                        $shortage['available'],
                    ),
                    $shortages,
                )
            ).'.'
        );
    }
}
