<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Finds the account's organizations that carry every chosen tag. Campaigns keeps the tags, decides which tags a
 * selection accepts, and refuses the others (ADR 0217).
 */
interface TaggedOrganizations
{
    /**
     * @param list<string> $tags as the member typed them
     *
     * @return list<OrganizationId> in no particular order
     */
    public function carrying(AccountId $accountId, array $tags): array;
}
