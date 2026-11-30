<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging;

/**
 * A slice of the holders a tag search found, newest first, after a cursor (ADR 0049), with how many it found in all
 * (ADR 0143). Ids sort in the order their holders were created.
 */
final readonly class IdSlice
{
    /**
     * @param list<string> $ids  newest first
     * @param string|null  $next the next slice's cursor, null when this one is the last
     */
    private function __construct(
        public array $ids,
        public int $found,
        public ?string $next,
    ) {
    }

    /**
     * @param list<string> $found in no particular order
     */
    public static function newestFirst(array $found, ?string $after, int $max): self
    {
        rsort($found, SORT_STRING);
        $remaining = array_values(array_filter($found, static fn (string $id): bool => null === $after || strcmp($id, $after) < 0));
        $slice = array_slice($remaining, 0, $max);

        return new self($slice, count($found), count($remaining) > $max ? array_last($slice) : null);
    }
}
