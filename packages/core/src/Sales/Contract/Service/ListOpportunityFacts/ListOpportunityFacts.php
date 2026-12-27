<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts;

final readonly class ListOpportunityFacts
{
    public function __construct(
        public string $accountId,
        public ?string $after,
        public int $max,
    ) {
    }
}
