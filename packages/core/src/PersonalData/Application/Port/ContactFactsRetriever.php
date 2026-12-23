<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Port;

use Prospecter\Core\PersonalData\Contract\Service\ListContactFacts\ContactFactsResponse;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Search\Slice;

interface ContactFactsRetriever
{
    /** Null for a member's profile, which is not a contact. */
    public function of(PersonId $id): ?ContactFactsResponse;

    /**
     * Newest first, after the cursor (ADR 0049).
     *
     * @return Slice<ContactFactsResponse>
     */
    public function sliceOf(AccountId $accountId, ?string $after, int $max): Slice;
}
