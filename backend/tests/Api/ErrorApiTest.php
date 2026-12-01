<?php

declare(strict_types=1);

namespace App\Tests\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Errors of the router, outside API Platform, have the same Problem Details shape as the others.
 */
final class ErrorApiTest extends WebTestCase
{
    public function testUnsupportedMethod(): void
    {
        $client = self::createClient();
        $client->request('DELETE', '/api/orders', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(405);
        self::assertResponseHeaderSame('Allow', 'GET, POST');
        self::assertSame(
            ['type' => 'urn:delta:problem:http.405', 'title' => 'Method Not Allowed', 'status' => 405,
                'detail' => 'Method Not Allowed.'],
            json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function testUnknownAddress(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/nothing-here', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(404);
        self::assertSame(
            ['type' => 'urn:delta:problem:http.404', 'title' => 'Not Found', 'status' => 404, 'detail' => 'Not Found.'],
            json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }
}
