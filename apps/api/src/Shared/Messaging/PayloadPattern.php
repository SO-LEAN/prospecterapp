<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use App\Shared\Typed;

/**
 * The `sync` delivery reads EventBridge's pattern for the part of the grammar that the subscriptions use
 * (ADR 0127).
 *
 * @see https://docs.aws.amazon.com/eventbridge/latest/userguide/eb-create-pattern-operators.html
 */
final class PayloadPattern
{
    private const string OR = '$or';

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $pattern
     */
    public static function matches(array $payload, array $pattern): bool
    {
        foreach ($pattern as $field => $expected) {
            $matched = self::OR === $field
                ? array_any((array) $expected, static fn (mixed $alternative): bool => is_array($alternative) && self::matches($payload, Typed::document($alternative)))
                : array_key_exists($field, $payload) && in_array($payload[$field], (array) $expected, true);

            if (!$matched) {
                return false;
            }
        }

        return true;
    }
}
