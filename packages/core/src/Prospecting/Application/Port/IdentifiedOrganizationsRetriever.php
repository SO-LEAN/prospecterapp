<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations\IdentifiedOrganizations;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\OrganizationClues;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads which of an account's organizations some clues may designate, without restoring them (ADR 0088). For each
 * set of clues, it looks up the keys `OrganizationKeys::among()` finds in them among what designates each
 * organization: the SIRET, the links, the website's domain, the emails, then the emails' domains. When no key
 * designates an organization, it reads the newest of those whose name begins like the clues' `CorporateNameKey`.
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
