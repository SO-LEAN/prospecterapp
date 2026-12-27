<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Response;

/**
 * ADR 0177.
 */
final readonly class Comparison
{
    /**
     * @param list<string> $completed
     * @param list<string> $differing
     */
    public function __construct(public array $completed, public array $differing)
    {
    }
}
