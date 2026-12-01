<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\ApiResource\Input\OrderInput;
use App\ApiResource\OrderResource;
use App\Exception\InsufficientStock;
use App\Exception\ProductsNotFound;
use App\Service\OrderPlacer;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

/**
 * POST /api/orders: the input is already valid (OrderInput), what is left needs the database.
 *
 * @implements ProcessorInterface<OrderInput, OrderResource>
 */
final readonly class OrderProcessor implements ProcessorInterface
{
    public const string PRODUCT_NOT_FOUND = 'order.product_not_found';

    public function __construct(private OrderPlacer $orderPlacer)
    {
    }

    /**
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     */
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): OrderResource {
        $quantities = [];
        foreach ($data->items as $item) {
            $quantities[$item->productId] = $item->quantity;
        }

        try {
            return OrderResource::fromEntity($this->orderPlacer->place($quantities));
        } catch (ProductsNotFound $exception) {
            throw new ValidationException($this->notFoundViolations($data, $exception->productIds));
        } catch (InsufficientStock $exception) {
            // The shortages go to the response as members of the problem (ProblemNormalizer).
            throw new ConflictHttpException($exception->getMessage(), $exception);
        }
    }

    /**
     * A violation on each item with a missing product, as if the validator found it: 422 with its pointer.
     *
     * @param list<int> $productIds
     */
    private function notFoundViolations(OrderInput $data, array $productIds): ConstraintViolationList
    {
        $violations = new ConstraintViolationList();
        foreach ($data->items as $index => $item) {
            if (in_array($item->productId, $productIds, true)) {
                $violations->add(new ConstraintViolation(
                    'This product does not exist.',
                    null,
                    [],
                    $data,
                    "items[$index].productId",
                    $item->productId,
                    code: self::PRODUCT_NOT_FOUND,
                ));
            }
        }

        return $violations;
    }
}
