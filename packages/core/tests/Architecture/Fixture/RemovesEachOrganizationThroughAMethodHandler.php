<?php

declare(strict_types=1);

namespace Tests\Core\Architecture\Fixture;

use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;

/**
 * A handler that changes several aggregates: its loop calls a method that removes each one.
 */
final readonly class RemovesEachOrganizationThroughAMethodHandler
{
    public function __construct(private OrganizationRepository $organizations)
    {
    }

    /**
     * @param list<OrganizationId> $ids
     */
    public function __invoke(array $ids): void
    {
        foreach ($this->organizations->ofIds($ids) as $organization) {
            $this->forget($organization);
        }
    }

    private function forget(Organization $organization): void
    {
        $this->organizations->remove($organization);
    }
}
