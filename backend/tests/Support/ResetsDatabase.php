<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\DataFixtures\AppFixtures;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Each test starts from the sample products (AppFixtures) with their ids 1-14 and no orders.
 *
 * Committed, not rolled back: the race test runs orders in other processes, which see committed data only.
 */
trait ResetsDatabase
{
    private static function resetDatabase(): void
    {
        $entityManager = self::entityManager();
        $connection = $entityManager->getConnection();

        // DELETE and a restart of the ids: about four times faster than TRUNCATE on these small tables.
        foreach (['order_items', 'orders', 'products'] as $table) {
            $connection->executeStatement('DELETE FROM '.$table);
            $connection->executeStatement('ALTER TABLE '.$table.' AUTO_INCREMENT = 1');
        }

        new AppFixtures()->load($entityManager);
        $entityManager->clear();
    }

    private static function stockOf(string $sku): int
    {
        $stock = self::entityManager()->getConnection()->fetchOne('SELECT stock FROM products WHERE sku = ?', [$sku]);
        self::assertIsNumeric($stock);

        return (int) $stock;
    }

    private static function orderCount(): int
    {
        $count = self::entityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM orders');
        self::assertIsNumeric($count);

        return (int) $count;
    }

    private static function entityManager(): EntityManagerInterface
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }
}
