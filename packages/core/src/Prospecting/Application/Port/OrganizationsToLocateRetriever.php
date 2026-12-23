<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganizationPage;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OrganizationsToLocateRetriever
{
    /**
     * Newest first (ADR 0049).
     */
    public function sliceOf(AccountId $accountId, ?string $after, int $max): FoundOrganizationPage;
}
