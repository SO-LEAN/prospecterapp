<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Port;

use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\OpportunityFactsResponse;
use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Search\Slice;

interface OpportunityFactsRetriever
{
    /**
     * @throws UnknownOpportunity once it is removed
     */
    public function of(AccountId $accountId, OpportunityId $id): OpportunityFactsResponse;

    /**
     * Newest first (ADR 0049).
     *
     * @return Slice<OpportunityFactsResponse>
     */
    public function sliceOf(AccountId $accountId, ?string $after, int $max): Slice;
}
