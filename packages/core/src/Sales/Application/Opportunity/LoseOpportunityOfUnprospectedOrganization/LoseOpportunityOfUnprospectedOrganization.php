<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\LoseOpportunityOfUnprospectedOrganization;

final readonly class LoseOpportunityOfUnprospectedOrganization
{
    public function __construct(
        public string $accountId,
        public string $opportunityId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
