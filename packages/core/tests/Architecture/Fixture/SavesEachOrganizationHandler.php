<?php

declare(strict_types=1);

namespace Tests\Core\Architecture\Fixture;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;

/**
 * A handler that changes several aggregates: it saves each one in a loop.
 */
final readonly class SavesEachOrganizationHandler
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
            $this->organizations->save($organization);
        }
    }
}
