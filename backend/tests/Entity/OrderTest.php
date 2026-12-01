<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Order;
use App\Entity\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OrderTest extends TestCase
{
    #[DataProvider('grossAmounts')]
    public function testGrossIsVatOnTheNetRoundedHalfUp(int $net, int $expectedGross): void
    {
        self::assertSame($expectedGross, Order::gross($net, 23));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function grossAmounts(): iterable
    {
        yield 'nothing' => [0, 0];
        yield 'exact' => [100, 123];
        yield 'half a grosz up' => [50, 62];          // 61,5
        yield 'below half down' => [11475, 14114];    // 14 114,25
        yield 'above half up' => [1, 1];              // 1,23
        yield 'over the 32-bit range' => [2_000_000_000, 2_460_000_000];
    }

    public function testAddsItemsAtTheProductPriceAndTakesThemFromStock(): void
    {
        $order = new Order(new \DateTimeImmutable('2026-12-01 12:00'));
        $meter = new Product('MIERNIK', 'KD11297', 3551, 12);
        $safe = new Product('SEJF', 'BOX-KEY-V2', 4373, 15);

        $order->addItem($meter, 2);
        $order->addItem($safe, 1);

        self::assertSame(11475, $order->getTotalNet());
        self::assertSame(14114, $order->getTotalGross());
        self::assertSame(23, $order->getVatRate());
        self::assertSame([2, 1], array_map(static fn ($item): int => $item->getQuantity(), $order->getItems()));
        self::assertSame(
            [$order, $order],
            array_map(static fn ($item): Order => $item->getOrder(), $order->getItems()),
        );
        self::assertSame(10, $meter->getStock());
        self::assertSame(14, $safe->getStock());
    }

    public function testHasNoIdUntilSaved(): void
    {
        $this->expectException(\LogicException::class);

        new Order(new \DateTimeImmutable())->getId();
    }
}
