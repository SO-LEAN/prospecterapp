<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts;

/**
 * Asks for the facts of the opportunities an account keeps, the most recently opened first, one slice after a cursor
 * (ADR 0049). Another context needs them to count the opportunities again from the state.
 */
final readonly class ListOpportunityFacts
{
    public function __construct(
        public string $accountId,
        public ?string $after,
        public int $max,
    ) {
    }
}
