<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations\IdentifiedOrganizations;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\OrganizationClues;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads which of an account's organizations some clues may designate, without restoring them (ADR 0088). For each
 * set of clues, it takes the keys that `OrganizationKeys::among()` finds in them, in this order: the SIRET, the links,
 * the website's domain, the emails, then the emails' domains. It looks up the organization that each key designates.
 * When no key designates one, it reads the newest organizations whose name begins like the clues' `CorporateNameKey`.
 */
interface IdentifiedOrganizationsRetriever
{
    /**
     * How many organizations whose name begins like the given one are compared by name. That is enough for a name
     * that several organizations share.
     */
    public const int NAMED_ALIKE_AT_MOST = 50;

    /**
     * @param list<OrganizationClues> $clues
     */
    public function identifiedBy(AccountId $accountId, array $clues): IdentifiedOrganizations;
}
