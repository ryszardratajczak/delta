<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Tests\Support\ResetsDatabase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Process\Process;

/**
 * Several people order the last piece at the same moment: exactly one gets it.
 *
 * Real concurrency needs separate processes with their own database connections (tests/Support/place-order.php);
 * without the row lock in ProductRepository::findForUpdate() several of them read stock 1 and all place an order.
 */
final class OrderRaceTest extends KernelTestCase
{
    use ResetsDatabase;

    private const int BUYERS = 8;

    public function testOnlyOneOfConcurrentOrdersGetsTheLastPiece(): void
    {
        $kernel = self::bootKernel();
        self::resetDatabase();
        self::assertSame(1, self::stockOf('DS-3WF1000-EI-2N/P'));

        // Time for every process to boot the kernel before the common start.
        $startAt = sprintf('%.6F', microtime(true) + 3);
        $processes = [];
        for ($i = 0; $i < self::BUYERS; ++$i) {
            $process = new Process(
                ['php', 'tests/Support/place-order.php', '2', $startAt],
                $kernel->getProjectDir(),
                ['APP_ENV' => 'test'],
            );
            $process->start();
            $processes[] = $process;
        }

        $results = [];
        foreach ($processes as $process) {
            $process->wait();
            self::assertTrue($process->isSuccessful(), $process->getErrorOutput());
            $results[] = $process->getOutput();
        }
        sort($results);

        self::assertSame(['insufficient', 'insufficient', 'insufficient', 'insufficient', 'insufficient',
            'insufficient', 'insufficient', 'placed'], $results);
        self::assertSame(0, self::stockOf('DS-3WF1000-EI-2N/P'));
        self::assertSame(1, self::orderCount());
    }
}
