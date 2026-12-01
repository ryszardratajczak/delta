<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Order;
use App\Exception\InsufficientStock;
use App\Exception\ProductsNotFound;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Places an order and takes its pieces from the stock, as one transaction: either both are saved or nothing.
 */
final readonly class OrderPlacer
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductRepository $productRepository,
    ) {
    }

    /**
     * @param array<int, int> $quantities pieces by product id, in the order of the items
     *
     * @throws ProductsNotFound  nothing is saved
     * @throws InsufficientStock nothing is saved
     */
    public function place(array $quantities): Order
    {
        // A transaction of the connection, not EntityManager::wrapInTransaction(): that one also closes the entity
        // manager on any exception, and a refused order (409) is an expected answer, not a failure.
        return $this->entityManager->getConnection()->transactional(function () use ($quantities): Order {
            // Locked until the commit or rollback: a concurrent order of the same products waits here and then sees
            // the stock this one leaves.
            $products = $this->productRepository->findForUpdate(array_keys($quantities));

            $missing = array_values(array_diff(array_keys($quantities), array_keys($products)));
            if ([] !== $missing) {
                throw new ProductsNotFound($missing);
            }

            $shortages = [];
            foreach ($quantities as $productId => $quantity) {
                $product = $products[$productId];
                if ($quantity > $product->getStock()) {
                    $shortages[] = [
                        'productId' => $productId,
                        'sku' => $product->getSku(),
                        'requested' => $quantity,
                        'available' => $product->getStock(),
                    ];
                }
            }
            if ([] !== $shortages) {
                throw new InsufficientStock($shortages);
            }

            $order = new Order(new \DateTimeImmutable());
            foreach ($quantities as $productId => $quantity) {
                $order->addItem($products[$productId], $quantity);
            }

            $this->entityManager->persist($order);
            $this->entityManager->flush();

            return $order;
        });
    }
}
