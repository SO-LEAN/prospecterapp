<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganizationPage;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;

interface FoundOrganizationRetriever
{
    /**
     * Newest first (ADR 0049). A search finds them by the beginning of their name or of their email (ADR 0071).
     */
    public function sliceProspectedBy(AccountId $accountId, ?SearchKey $search, ?string $after, int $max): FoundOrganizationPage;

    /**
     * @return list<OrganizationId>
     */
    public function idsFoundBy(AccountId $accountId, SearchKey $search): array;
}
