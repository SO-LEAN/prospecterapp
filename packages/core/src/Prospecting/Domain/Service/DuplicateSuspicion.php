<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Service;

use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;

/** The rule covers the account's whole prospecting base, which no single organization reaches (ADR 0039). */
final readonly class DuplicateSuspicion
{
    public function __construct(private OrganizationRepository $organizations)
    {
    }

    /**
     * @return list<OrganizationId>
     */
    #[\NoDiscard]
    public function resemblingTo(Organization $organization): array
    {
        $key = $organization->resemblanceKey();

        return null === $key ? [] : $this->organizations->resembling($organization->accountId(), $key, except: $organization->id());
    }
}
