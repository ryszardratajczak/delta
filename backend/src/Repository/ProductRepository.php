<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
final class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * Products whose name or SKU contains the text, best matches first: an exact name or SKU, then a name or SKU
     * starting with the text, then the rest; alphabetically by name within each group. A blank text returns all
     * products by name.
     *
     * The columns use the utf8mb4_0900_ai_ci collation, so the comparison ignores case and Polish characters
     * ("zarowka" finds "Żarówka") without LOWER().
     *
     * @return list<Product>
     */
    public function search(string $text): array
    {
        $text = trim($text);
        $queryBuilder = $this->createQueryBuilder('p')->orderBy('p.name')->addOrderBy('p.id');

        if ('' !== $text) {
            // "%" and "_" typed by the user are plain characters, not LIKE wildcards.
            $escaped = addcslashes($text, '\\%_');

            $queryBuilder
                ->addSelect(
                    'CASE WHEN p.name = :exact OR p.sku = :exact THEN 0 '
                    .'WHEN p.name LIKE :prefix OR p.sku LIKE :prefix THEN 1 '
                    .'ELSE 2 END AS HIDDEN relevance'
                )
                ->where('p.name LIKE :contains OR p.sku LIKE :contains')
                ->setParameter('exact', $text)
                ->setParameter('prefix', $escaped.'%')
                ->setParameter('contains', '%'.$escaped.'%')
                ->orderBy('relevance')
                ->addOrderBy('p.name')
                ->addOrderBy('p.id');
        }

        /** @var list<Product> $products */
        $products = $queryBuilder->getQuery()->getResult();

        return $products;
    }

    /**
     * Locks the products for the rest of the transaction (SELECT ... FOR UPDATE): another transaction that wants them
     * waits until this one ends, and then reads the stock this one left. The rows are locked in the order of their
     * id, so two transactions never wait for each other (no deadlock).
     *
     * @param list<int> $ids
     *
     * @return array<int, Product> the found products by id; a missing id is not a key
     */
    public function findForUpdate(array $ids): array
    {
        /** @var list<Product> $products */
        $products = $this->createQueryBuilder('p')
            ->where('p.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('p.id')
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            // A product already in the entity manager would otherwise keep the stock read before the lock.
            ->setHint(Query::HINT_REFRESH, true)
            ->getResult();

        $byId = [];
        foreach ($products as $product) {
            $byId[$product->getId()] = $product;
        }

        return $byId;
    }
}
