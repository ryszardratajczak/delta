<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A product in the warehouse. Amounts are in grosze (1299 = 12,99 zł).
 *
 * The database also refuses a negative price or stock (CHECK constraints in the migration).
 */
#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'products')]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(type: Types::STRING, length: 255)]
        private string $name,
        #[ORM\Column(type: Types::STRING, length: 64, unique: true)]
        private string $sku,
        #[ORM\Column(type: Types::INTEGER)]
        private int $netPrice,
        #[ORM\Column(type: Types::INTEGER)]
        private int $stock,
    ) {
    }

    public function getId(): int
    {
        return $this->id ?? throw new \LogicException('The product has no id until it is saved.');
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getNetPrice(): int
    {
        return $this->netPrice;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    /**
     * The caller checks the stock first (OrderPlacer); this only guards against a bug.
     */
    public function removeFromStock(int $quantity): void
    {
        if ($quantity <= 0 || $quantity > $this->stock) {
            $message = sprintf('Cannot take %d of %d pieces of %s.', $quantity, $this->stock, $this->sku);

            throw new \LogicException($message);
        }

        $this->stock -= $quantity;
    }
}
