<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganizationPage;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the organizations an account prospects that the map cannot place, as a list shows them, without restoring
 * them (ADR 0088).
 */
interface OrganizationsToLocateRetriever
{
    /**
     * Returns the account's organizations without a geo point after the cursor, newest first (ADR 0049).
     */
    public function sliceOf(AccountId $accountId, ?string $after, int $max): FoundOrganizationPage;
}
