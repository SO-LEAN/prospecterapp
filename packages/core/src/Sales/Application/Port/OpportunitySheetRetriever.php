<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Port;

use Prospecter\Core\Sales\Application\Opportunity\HistoryFilter;
use Prospecter\Core\Sales\Application\Opportunity\OpenOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\OpportunityHistory;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OpportunitySheetRetriever
{
    /**
     * @throws UnknownOpportunity
     */
    public function get(AccountId $accountId, OpportunityId $id): OpportunitySheet;

    public function openOf(AccountId $accountId): OpenOpportunities;

    public function historyOf(AccountId $accountId, HistoryFilter $filter, ?string $after, int $max): OpportunityHistory;

    /**
     * @return list<OpportunitySheet> open or closed, in no order
     */
    public function involving(AccountId $accountId, OrganizationId $organization): array;

    /**
     * @return list<OpportunitySheet> open or closed, in no order
     */
    public function namingInterlocutor(AccountId $accountId, ContactId $contact): array;
}
