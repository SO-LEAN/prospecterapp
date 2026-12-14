<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Port;

use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\OpportunityFactsResponse;
use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Search\Slice;

/**
 * Reads the opportunities' facts as the other contexts count them, without restoring the opportunities (ADR 0088). It
 * is the only reading of these facts, for their event and for their service.
 */
interface OpportunityFactsRetriever
{
    /**
     * Returns the opportunity's facts as the command is about to write them.
     *
     * @throws UnknownOpportunity once it is removed: its erasure gives its terminal facts
     */
    public function of(AccountId $accountId, OpportunityId $id): OpportunityFactsResponse;

    /**
     * Returns the facts of the account's opportunities after the cursor, newest first (ADR 0049).
     *
     * @return Slice<OpportunityFactsResponse>
     */
    public function sliceOf(AccountId $accountId, ?string $after, int $max): Slice;
}
