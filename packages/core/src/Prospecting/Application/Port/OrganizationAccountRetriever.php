<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Organization\OrganizationAccounts;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;

/**
 * Reads the account that prospects each of some organizations, and their emails, without restoring them (ADR 0088).
 */
interface OrganizationAccountRetriever
{
    /**
     * Returns those of the organizations that exist among these ids, in no particular order.
     *
     * @param list<OrganizationId> $ids
     */
    public function ofIds(array $ids): OrganizationAccounts;
}
