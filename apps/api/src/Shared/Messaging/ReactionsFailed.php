<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

/**
 * Several commands of one reaction failed, each for its own aggregate (ADR 0243). The worker ran every command first:
 * those that succeeded are in their inbox, and an attempt again runs only the others.
 */
final class ReactionsFailed extends \RuntimeException
{
    /**
     * @param non-empty-list<\Throwable> $failures
     */
    private function __construct(public readonly array $failures)
    {
        parent::__construct(implode(' / ', array_map(static fn (\Throwable $failure): string => $failure->getMessage(), $failures)), previous: $failures[0]);
    }

    /**
     * @param non-empty-list<\Throwable> $failures
     */
    public static function of(array $failures): \Throwable
    {
        return 1 === count($failures) ? $failures[0] : new self($failures);
    }
}
