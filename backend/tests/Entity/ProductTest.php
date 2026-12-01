<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The entity without the database: the API tests only read products, which Doctrine builds without the constructor.
 */
final class ProductTest extends TestCase
{
    public function testKeepsWhatItWasCreatedWith(): void
    {
        $product = new Product('MIERNIK UNIWERSALNY KD11297 Kraft&Dele', 'KD11297', 3551, 12);

        self::assertSame('MIERNIK UNIWERSALNY KD11297 Kraft&Dele', $product->getName());
        self::assertSame('KD11297', $product->getSku());
        self::assertSame(3551, $product->getNetPrice());
        self::assertSame(12, $product->getStock());
    }

    public function testTakesPiecesDownToZero(): void
    {
        $product = new Product('MIERNIK UNIWERSALNY KD11297 Kraft&Dele', 'KD11297', 3551, 12);

        $product->removeFromStock(12);

        self::assertSame(0, $product->getStock());
    }

    #[DataProvider('impossibleQuantities')]
    public function testRefusesToTakeMoreThanInStockOrNothing(int $quantity): void
    {
        $product = new Product('MIERNIK UNIWERSALNY KD11297 Kraft&Dele', 'KD11297', 3551, 12);

        $this->expectException(\LogicException::class);

        $product->removeFromStock($quantity);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function impossibleQuantities(): iterable
    {
        yield 'more than in stock' => [13];
        yield 'nothing' => [0];
        yield 'negative' => [-1];
    }

    public function testHasNoIdUntilSaved(): void
    {
        $product = new Product('MIERNIK UNIWERSALNY KD11297 Kraft&Dele', 'KD11297', 3551, 12);

        $this->expectException(\LogicException::class);

        $product->getId();
    }
}
