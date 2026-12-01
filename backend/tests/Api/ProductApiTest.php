<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Tests\Support\ResetsDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * GET /api/products on the sample products (AppFixtures).
 */
final class ProductApiTest extends WebTestCase
{
    use ResetsDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::resetDatabase();
    }

    public function testListsAllProductsByName(): void
    {
        $products = $this->getProducts('/api/products');

        self::assertCount(14, $products);
        self::assertSame('BEZPRZEWODOWY MOST WI-FI DS-3WF1000-EI-2N/P 2.4 GHz Hikvision', $products[0]['name']);
        self::assertSame('ZESTAW BITÓW KD10473 14 SZT. 1/4"', $products[13]['name']);
    }

    public function testReturnsEveryFieldWithAmountsInGrosze(): void
    {
        $products = $this->getProducts('/api/products?q=KD11297');

        self::assertCount(1, $products);
        self::assertSame(
            ['name' => 'MIERNIK UNIWERSALNY KD11297 Kraft&Dele', 'sku' => 'KD11297', 'netPrice' => 3551, 'stock' => 12],
            array_diff_key($products[0], ['id' => true]),
        );
        self::assertIsInt($products[0]['id']);
    }

    /**
     * @param list<string> $expectedNames
     */
    #[DataProvider('searches')]
    public function testSearchesByNameOrSkuBestMatchesFirst(string $text, array $expectedNames): void
    {
        $products = $this->getProducts('/api/products?q='.rawurlencode($text));

        self::assertSame($expectedNames, array_column($products, 'name'));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function searches(): iterable
    {
        yield 'a name starting with the text before names containing it, though later alphabetically' => [
            'mier', [
                'MIERNIK UNIWERSALNY KD11297 Kraft&Dele',
                'KĄTOMIERZ CYFROWY KD3560 4 X 90 ° Kraft&Dele',
                'KĄTOMIERZ ELEKTRYCZNY Z POZIOMICĄ KD3561 40 cm, 0 ° ... 225 ° Kraft&Dele',
            ],
        ];
        yield 'exact SKU' => ['KD3560', ['KĄTOMIERZ CYFROWY KD3560 4 X 90 ° Kraft&Dele']];
        yield 'SKU starting with the text' => ['kd35', [
            'KĄTOMIERZ CYFROWY KD3560 4 X 90 ° Kraft&Dele',
            'KĄTOMIERZ ELEKTRYCZNY Z POZIOMICĄ KD3561 40 cm, 0 ° ... 225 ° Kraft&Dele',
        ]];
        yield 'part of a SKU' => ['3MRC', ['KAMERA IP TC-C34UV 3MRC-4 Lite Series - 4 Mpx 4 mm TIANDY']];
        yield 'any case, no Polish characters' => ['bitow', ['ZESTAW BITÓW KD10473 14 SZT. 1/4"']];
        yield 'ą found as a' => ['poziomica', [
            'KĄTOMIERZ ELEKTRYCZNY Z POZIOMICĄ KD3561 40 cm, 0 ° ... 225 ° Kraft&Dele',
        ]];
        yield 'text around spaces trimmed' => ['  sejf  ', ['SEJF NA KLUCZE BOX-KEY-V2 RED EAGLE']];
        yield '% is a character, not a wildcard' => ['%', []];
        yield '_ is a character, not a wildcard' => ['_', []];
        yield 'no match' => ['xyz', []];
    }

    public function testBlankSearchListsAllProducts(): void
    {
        self::assertCount(14, $this->getProducts('/api/products?q=%20%20'));
    }

    public function testRefusesSearchTextLongerThan255Characters(): void
    {
        $this->client->request('GET', '/api/products?q='.str_repeat('a', 256));

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getProducts(string $uri): array
    {
        $this->client->request('GET', $uri);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        /** @var list<array<string, mixed>> $products */
        $products = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        return $products;
    }
}
