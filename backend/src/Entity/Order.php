<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * An order. The VAT rate and the totals are kept as they were when it was placed, so a later change of a price or of
 * the rate does not change it. Amounts are in grosze.
 */
#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'orders')]
class Order
{
    public const int VAT_RATE = 23;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::INTEGER)]
    private int $vatRate = self::VAT_RATE;

    #[ORM\Column(type: Types::BIGINT)]
    private int $totalNet = 0;

    #[ORM\Column(type: Types::BIGINT)]
    private int $totalGross = 0;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'order', cascade: ['persist'])]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $items;

    public function __construct(
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $createdAt,
    ) {
        $this->items = new ArrayCollection();
    }

    /**
     * Adds the product at its current price and takes the pieces from its stock.
     */
    public function addItem(Product $product, int $quantity): void
    {
        $product->removeFromStock($quantity);
        $item = new OrderItem($this, $product, $quantity, $product->getNetPrice());
        $this->items->add($item);

        $this->totalNet += $item->getLineNet();
        $this->totalGross = self::gross($this->totalNet, $this->vatRate);
    }

    /**
     * The gross amount of a net one: VAT on the whole sum, rounded half up to a grosz, in integers only.
     */
    public static function gross(int $net, int $vatRate): int
    {
        return intdiv($net * (100 + $vatRate) + 50, 100);
    }

    public function getId(): int
    {
        return $this->id ?? throw new \LogicException('The order has no id until it is saved.');
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getVatRate(): int
    {
        return $this->vatRate;
    }

    public function getTotalNet(): int
    {
        return $this->totalNet;
    }

    public function getTotalGross(): int
    {
        return $this->totalGross;
    }

    /**
     * @return list<OrderItem>
     */
    public function getItems(): array
    {
        return array_values($this->items->toArray());
    }
}
