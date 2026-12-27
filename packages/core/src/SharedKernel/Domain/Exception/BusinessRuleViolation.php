<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Exception;

/**
 * ADR 0073.
 */
class BusinessRuleViolation extends BusinessException
{
    public const string WHOLE = '*';

    /**
     * @param array<string, string> $context
     */
    final protected function __construct(string $message, public readonly string $field, ?\Throwable $previous, public readonly array $context)
    {
        parent::__construct($message, previous: $previous);
    }

    /**
     * @param array<string, string> $context
     */
    public static function because(string $message, string $field = self::WHOLE, ?\Throwable $previous = null, array $context = []): static
    {
        return new static($message, $field, $previous, $context);
    }
}
