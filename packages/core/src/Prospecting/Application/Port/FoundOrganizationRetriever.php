<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganizationPage;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;

/**
 * Reads the organizations an account prospects as a list shows them, without restoring them (ADR 0088).
 */
interface FoundOrganizationRetriever
{
    /**
     * Returns the account's organizations after the cursor, newest first (ADR 0049). When a search is given, it finds
     * them by the beginning of their name or of their email (ADR 0071).
     */
    public function sliceProspectedBy(AccountId $accountId, ?SearchKey $search, ?string $after, int $max): FoundOrganizationPage;

    /**
     * Returns the identifiers of all the account's organizations that the search finds, in no particular order.
     *
     * @return list<OrganizationId>
     */
    public function idsFoundBy(AccountId $accountId, SearchKey $search): array;
}
