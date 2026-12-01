<?php

declare(strict_types=1);

namespace App\Serializer;

use ApiPlatform\State\ApiResource\Error;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Exception\InsufficientStock;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Constraints\Unique;
use Symfony\Component\Validator\ConstraintViolationInterface;

/**
 * Every API error as Problem Details (RFC 9457) of the README: "type" urn:delta:problem:<code>, by which a client tells
 * the problems apart, "title" of the type, "status", "detail" for a human, and members of the type:
 *
 * - a validation error (422): "errors", one per invalid value, with "pointer" into the content (JSON Pointer,
 *   RFC 6901) or "parameter" of the query, its "detail" and "code";
 * - not enough in stock (409): "shortages", per product the pieces requested and available;
 * - anything else: http.<status>, e.g. http.400, also an error of the router outside API Platform (an unknown
 *   address, a method the address does not support).
 *
 * No stack trace and no cause of a server error, not even in debug mode: the log has them.
 */
final class ProblemNormalizer implements NormalizerInterface, NormalizerAwareInterface
{
    use NormalizerAwareTrait;

    public const string TYPE_PREFIX = 'urn:delta:problem:';

    private const string ALREADY_CALLED = 'app_problem_normalizer_called';

    /** Readable codes of the constraint violations the API can give; any other keeps its own code. */
    private const array CODES = [
        Type::INVALID_TYPE_ERROR => 'invalid_type',
        GreaterThan::TOO_LOW_ERROR => 'not_positive',
        Count::TOO_FEW_ERROR => 'too_few',
        Unique::IS_NOT_UNIQUE => 'not_unique',
        Length::TOO_LONG_ERROR => 'too_long',
    ];

    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    public function normalize(mixed $data, ?string $format = null, array $context = []): array
    {
        if ($data instanceof FlattenException) {
            $status = $data->getStatusCode();
            $title = Response::$statusTexts[$status] ?? 'Error';

            return $this->problem('http.'.$status, $title, $status, $title.'.');
        }

        $context[self::ALREADY_CALLED] = true;
        $normalized = $this->normalizer->normalize($data, $format, $context);
        $status = is_array($normalized) && is_int($normalized['status'] ?? null) ? $normalized['status'] : 500;
        $detail = is_array($normalized) && is_string($normalized['detail'] ?? null) ? $normalized['detail'] : '';

        if ($data instanceof ValidationException) {
            return $this->problem('validation_failed', 'Validation failed', $status, $detail) + [
                'errors' => array_map($this->error(...), iterator_to_array($data->getConstraintViolationList())),
            ];
        }

        $cause = $data instanceof Error ? $data->getPrevious() : null;
        if ($cause instanceof InsufficientStock) {
            return $this->problem('order.insufficient_stock', 'Insufficient stock', $status, $detail) + [
                'shortages' => $cause->shortages,
            ];
        }

        $title = Response::$statusTexts[$status] ?? 'Error';

        return $this->problem('http.'.$status, $title, $status, $status >= 500 ? $title.'.' : $detail);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return ($data instanceof Error || $data instanceof ValidationException || $data instanceof FlattenException)
            && !isset($context[self::ALREADY_CALLED]);
    }

    /**
     * Not cacheable: the support depends on the context (the inner call must be skipped).
     *
     * @return array<class-string, bool>
     */
    public function getSupportedTypes(?string $format): array
    {
        return [Error::class => false, ValidationException::class => false, FlattenException::class => false];
    }

    /**
     * @return array{type: string, title: string, status: int, detail: string}
     */
    private function problem(string $code, string $title, int $status, string $detail): array
    {
        return ['type' => self::TYPE_PREFIX.$code, 'title' => $title, 'status' => $status, 'detail' => $detail];
    }

    /**
     * @return array<string, string>
     */
    private function error(ConstraintViolationInterface $violation): array
    {
        $path = $violation->getPropertyPath();
        // A value of the query string (e.g. "q") or of the content (e.g. "items[1].quantity" → /items/1/quantity).
        $name = (string) strtok($path, '[.');
        $where = $this->requestStack->getCurrentRequest()?->query->has($name)
            ? ['parameter' => $path]
            : ['pointer' => '/'.str_replace(['[', ']', '.'], ['/', '', '/'], $path)];
        $code = (string) $violation->getCode();

        return $where + ['detail' => (string) $violation->getMessage(), 'code' => self::CODES[$code] ?? $code];
    }
}
