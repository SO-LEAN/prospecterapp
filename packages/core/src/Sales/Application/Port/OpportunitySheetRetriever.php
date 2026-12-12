<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Port;

use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads an account's opportunities as their repository saved them, without restoring them (ADR 0088). Their
 * organizations carry the names the opportunities kept. It asks the domain for the intents their state allows.
 */
interface OpportunitySheetRetriever
{
    /**
     * @throws UnknownOpportunity when the account has no opportunity with this id
     */
    public function get(AccountId $accountId, OpportunityId $id): OpportunitySheet;

    /**
     * @return list<OpportunitySheet> the account's open opportunities, in no order
     */
    public function openOf(AccountId $accountId): array;
}
