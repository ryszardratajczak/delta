<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\OrderResource;
use App\Repository\OrderRepository;

/**
 * @implements ProviderInterface<OrderResource>
 */
final readonly class OrderProvider implements ProviderInterface
{
    public function __construct(private OrderRepository $orderRepository)
    {
    }

    /**
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     *
     * @return list<OrderResource>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(OrderResource::fromEntity(...), $this->orderRepository->findAllNewestFirst());
    }
}
