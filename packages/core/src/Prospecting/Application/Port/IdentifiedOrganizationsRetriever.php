<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations\IdentifiedOrganizations;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\OrganizationClues;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface IdentifiedOrganizationsRetriever
{
    public const int NAMED_ALIKE_AT_MOST = 50;

    /**
     * @param list<OrganizationClues> $clues
     */
    public function identifiedBy(AccountId $accountId, array $clues): IdentifiedOrganizations;
}
