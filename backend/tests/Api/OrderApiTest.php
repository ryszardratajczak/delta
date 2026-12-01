<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Tests\Support\ResetsDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * POST and GET /api/orders. The products of AppFixtures used here, by id:
 *
 * - 1: BOX-KEY-V2, 15 in stock, 43,73 zł
 * - 2: DS-3WF1000-EI-2N/P, 1 in stock (the last piece)
 * - 5: KD11297, 12 in stock, 35,51 zł
 * - 7: KD3561, none in stock
 */
final class OrderApiTest extends WebTestCase
{
    use ResetsDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::resetDatabase();
    }

    public function testPlacesOrderAndTakesPiecesFromStock(): void
    {
        $order = $this->placeOrder([['productId' => 5, 'quantity' => 2], ['productId' => 1, 'quantity' => 1]]);

        self::assertResponseStatusCodeSame(201);
        self::assertIsInt($order['id']);
        self::assertSame(23, $order['vatRate']);
        // 2 × 35,51 + 43,73 = 114,75 zł net; × 1,23 = 141,1425 → 141,14 zł gross.
        self::assertSame(11475, $order['totalNet']);
        self::assertSame(14114, $order['totalGross']);
        self::assertSame([
            [
                'productId' => 5,
                'name' => 'MIERNIK UNIWERSALNY KD11297 Kraft&Dele',
                'sku' => 'KD11297',
                'quantity' => 2,
                'unitNetPrice' => 3551,
                'lineNet' => 7102,
            ],
            [
                'productId' => 1,
                'name' => 'SEJF NA KLUCZE BOX-KEY-V2 RED EAGLE',
                'sku' => 'BOX-KEY-V2',
                'quantity' => 1,
                'unitNetPrice' => 4373,
                'lineNet' => 4373,
            ],
        ], $order['items']);
        self::assertSame(10, self::stockOf('KD11297'));
        self::assertSame(14, self::stockOf('BOX-KEY-V2'));
    }

    public function testTakesTheLastPiece(): void
    {
        $this->placeOrder([['productId' => 2, 'quantity' => 1]]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame(0, self::stockOf('DS-3WF1000-EI-2N/P'));
    }

    public function testRefusesOrderAboveStockAndSavesNothing(): void
    {
        $problem = $this->placeOrder([
            ['productId' => 5, 'quantity' => 1],
            ['productId' => 2, 'quantity' => 2],
            ['productId' => 7, 'quantity' => 1],
        ]);

        self::assertResponseStatusCodeSame(409);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        self::assertSame('urn:delta:problem:order.insufficient_stock', $problem['type']);
        self::assertSame([
            ['productId' => 2, 'sku' => 'DS-3WF1000-EI-2N/P', 'requested' => 2, 'available' => 1],
            ['productId' => 7, 'sku' => 'KD3561', 'requested' => 1, 'available' => 0],
        ], $problem['shortages']);
        // Not even the item that was in stock.
        self::assertSame(12, self::stockOf('KD11297'));
        self::assertSame(0, self::orderCount());
    }

    /**
     * @param array<mixed>                               $content
     * @param list<array{pointer: string, code: string}> $expectedErrors
     */
    #[DataProvider('invalidOrders')]
    public function testRefusesInvalidOrderAndSavesNothing(array $content, array $expectedErrors): void
    {
        $problem = $this->postOrder($content);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        self::assertSame('urn:delta:problem:validation_failed', $problem['type']);
        self::assertIsArray($problem['errors']);
        self::assertSame($expectedErrors, array_map(
            static fn (mixed $error): array => [
                'pointer' => is_array($error) ? $error['pointer'] ?? null : null,
                'code' => is_array($error) ? $error['code'] ?? null : null,
            ],
            $problem['errors'],
        ));
        self::assertSame(12, self::stockOf('KD11297'));
        self::assertSame(0, self::orderCount());
    }

    /**
     * @return iterable<string, array{array<mixed>, list<array{pointer: string, code: string}>}>
     */
    public static function invalidOrders(): iterable
    {
        yield 'no items' => [[], [['pointer' => '/items', 'code' => 'too_few']]];
        yield 'empty items' => [['items' => []], [['pointer' => '/items', 'code' => 'too_few']]];
        yield 'zero pieces' => [
            ['items' => [['productId' => 5, 'quantity' => 0]]],
            [['pointer' => '/items/0/quantity', 'code' => 'not_positive']],
        ];
        yield 'negative pieces' => [
            ['items' => [['productId' => 5, 'quantity' => -1]]],
            [['pointer' => '/items/0/quantity', 'code' => 'not_positive']],
        ];
        yield 'fraction of a piece' => [
            ['items' => [['productId' => 5, 'quantity' => 1.5]]],
            [['pointer' => '/items/0/quantity', 'code' => 'invalid_type']],
        ];
        yield 'pieces as text' => [
            ['items' => [['productId' => 5, 'quantity' => '2']]],
            [['pointer' => '/items/0/quantity', 'code' => 'invalid_type']],
        ];
        yield 'no product' => [
            ['items' => [['quantity' => 1]]],
            [['pointer' => '/items/0/productId', 'code' => 'not_positive']],
        ];
        yield 'the same product twice' => [
            ['items' => [['productId' => 5, 'quantity' => 1], ['productId' => 5, 'quantity' => 2]]],
            [['pointer' => '/items/1/productId', 'code' => 'not_unique']],
        ];
        yield 'a product that does not exist' => [
            ['items' => [['productId' => 5, 'quantity' => 1], ['productId' => 999, 'quantity' => 1]]],
            [['pointer' => '/items/1/productId', 'code' => 'order.product_not_found']],
        ];
    }

    public function testRefusesInvalidJson(): void
    {
        $this->client->request(
            'POST',
            '/api/orders',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{"items":',
        );

        self::assertResponseStatusCodeSame(400);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        self::assertSame('urn:delta:problem:http.400', $this->json()['type']);
    }

    public function testListsOrdersNewestFirst(): void
    {
        $first = $this->placeOrder([['productId' => 1, 'quantity' => 1]]);
        $second = $this->placeOrder([['productId' => 5, 'quantity' => 3], ['productId' => 1, 'quantity' => 2]]);

        $this->client->request('GET', '/api/orders');

        self::assertResponseIsSuccessful();
        self::assertSame([$second, $first], $this->json());
    }

    public function testOrderKeepsThePriceItWasPlacedAt(): void
    {
        $this->placeOrder([['productId' => 5, 'quantity' => 1]]);
        self::entityManager()->getConnection()
            ->executeStatement("UPDATE products SET net_price = 9999 WHERE sku = 'KD11297'");

        $this->client->request('GET', '/api/orders');

        $orders = $this->json();
        self::assertIsArray($orders[0]);
        self::assertSame(3551, $orders[0]['totalNet']);
    }

    /**
     * @param list<array{productId: int, quantity: int}> $items
     *
     * @return array<mixed>
     */
    private function placeOrder(array $items): array
    {
        return $this->postOrder(['items' => $items]);
    }

    /**
     * @param array<mixed> $content
     *
     * @return array<mixed>
     */
    private function postOrder(array $content): array
    {
        $this->client->request(
            'POST',
            '/api/orders',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($content, JSON_THROW_ON_ERROR),
        );

        return $this->json();
    }

    /**
     * @return array<mixed>
     */
    private function json(): array
    {
        $json = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($json);

        return $json;
    }
}
