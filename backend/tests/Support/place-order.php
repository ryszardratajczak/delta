<?php

declare(strict_types=1);

/*
 * One order of one piece of a product, for OrderRaceTest, which starts several of these at once.
 *
 * Usage: php tests/Support/place-order.php <product id> <start time as a Unix timestamp with microseconds>
 * Prints "placed" or "insufficient".
 */

use App\Exception\InsufficientStock;
use App\Kernel;
use App\Service\OrderPlacer;
use Psr\Container\ContainerInterface;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$_SERVER['APP_ENV'] = 'test';
new Dotenv()->bootEnv(dirname(__DIR__, 2).'/.env');

/** @var array{string, string, string} $arguments */
$arguments = $_SERVER['argv'];
[, $productId, $startAt] = $arguments;

$kernel = new Kernel('test', true);
$kernel->boot();
$testContainer = $kernel->getContainer()->get('test.service_container');
$orderPlacer = $testContainer instanceof ContainerInterface ? $testContainer->get(OrderPlacer::class) : null;
if (!$orderPlacer instanceof OrderPlacer) {
    throw new LogicException('No OrderPlacer in the container.');
}

// All the processes place their order at the same moment, after each has booted the kernel.
if (microtime(true) < (float) $startAt) {
    time_sleep_until((float) $startAt);
}

try {
    $orderPlacer->place([(int) $productId => 1]);
    echo 'placed';
} catch (InsufficientStock) {
    echo 'insufficient';
}
