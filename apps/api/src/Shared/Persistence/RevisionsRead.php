<?php

declare(strict_types=1);

namespace App\Shared\Persistence;

use Symfony\Contracts\Service\ResetInterface;

/**
 * It holds one request's state, emptied at the end (ADR 0187).
 */
final class RevisionsRead implements ResetInterface
{
    /** @var array<string, int|null> keyed by watched item, the revision at its last read, or null before any read */
    private array $revisions = [];

    public function watch(string $table, string $pk, string $sk): void
    {
        $this->revisions[Write::itemOf($table, $pk, $sk)] ??= null;
    }

    /**
     * @param array<string, mixed>|null $item null when the item is absent
     */
    public function note(string $table, string $pk, string $sk, ?array $item): void
    {
        $watched = Write::itemOf($table, $pk, $sk);

        if (array_key_exists($watched, $this->revisions)) {
            $this->revisions[$watched] = Revision::of($item);
        }
    }

    public function of(string $table, string $pk, string $sk): int
    {
        return $this->revisions[Write::itemOf($table, $pk, $sk)] ?? throw new \LogicException(sprintf('The item %s / %s of %s was not read since watched', $pk, $sk, $table));
    }

    public function reset(): void
    {
        $this->revisions = [];
    }
}
