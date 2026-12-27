<?php

declare(strict_types=1);

namespace Tests\Core\Architecture\Fixture;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;

/**
 * A handler that changes one aggregate: it loops to read, then saves after the loop.
 */
final readonly class SavesOneOrganizationHandler
{
    public function __construct(private OrganizationRepository $organizations)
    {
    }

    public function __invoke(OrganizationId $id): void
    {
        $organization = $this->organizations->get($id);

        foreach ($this->organizations->ofIds([$id]) as $restored) {
            $organization = $restored;
        }

        $this->organizations->save($organization);
    }
}
