<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Policy;

use Prospecter\Core\Prospecting\Contract\Event\OrganizationFactsChanged;
use Prospecter\Core\Sales\Application\Opportunity\LoseOpportunityOfUnprospectedOrganization\LoseOpportunityOfUnprospectedOrganization;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfOrganizationRetriever;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * When the account no longer prospects an organization, its terminal fact loses each open opportunity dealing with it,
 * one command per opportunity (ADR 0243, 0263).
 */
final readonly class LoseOpportunityOfUnprospectedOrganizationPolicy implements Policy
{
    public function __construct(private OpportunitiesOfOrganizationRetriever $opportunities)
    {
    }

    /**
     * @return array<string, LoseOpportunityOfUnprospectedOrganization> by opportunity
     */
    public function __invoke(OrganizationFactsChanged $event): array
    {
        if ($event->present) {
            return [];
        }
        $commands = [];

        foreach ($this->opportunities->dealingWith(new AccountId($event->accountId), new OrganizationId($event->organizationId)) as $opportunity) {
            $commands[$opportunity] = new LoseOpportunityOfUnprospectedOrganization($event->accountId, $opportunity, $event->occurredAt);
        }

        return $commands;
    }
}
