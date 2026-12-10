<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\LoseOpportunityOfUnprospectedOrganization;

/**
 * The account no longer prospects the organization the opportunity deals with: an open opportunity is lost for an
 * abandoned project. A closed one stays as it is, with the name it kept (ADR 0263).
 */
final readonly class LoseOpportunityOfUnprospectedOrganization
{
    public function __construct(
        public string $accountId,
        public string $opportunityId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
