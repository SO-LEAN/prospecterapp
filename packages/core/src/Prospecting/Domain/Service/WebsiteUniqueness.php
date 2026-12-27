<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Service;

use Prospecter\Core\Prospecting\Domain\Exception\WebsiteAlreadyUsed;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;

/** The rule covers the account's whole prospecting base, which no single organization reaches (ADR 0039). */
final readonly class WebsiteUniqueness
{
    public function __construct(private OrganizationRepository $organizations)
    {
    }

    /**
     * @throws WebsiteAlreadyUsed
     */
    public function ensureAvailableFor(Organization $organization): void
    {
        $website = $organization->website();
        $holder = null === $website ? null : $this->organizations->withWebsiteOfDomain($organization->accountId(), $website, except: $organization->id());

        if (null !== $holder) {
            throw WebsiteAlreadyUsed::by($holder->fullName());
        }
    }
}
