<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Search;

/**
 * A client walks a list with the cursor and never counts it (ADR 0049).
 *
 * @template T
 */
final readonly class Slice
{
    /**
     * @param list<T>     $content
     * @param string|null $next    null on the last slice
     */
    public function __construct(
        public array $content,
        public ?string $next,
    ) {
    }
}
