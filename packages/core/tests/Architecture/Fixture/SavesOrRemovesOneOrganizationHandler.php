<?php

declare(strict_types=1);

namespace Tests\Core\Architecture\Fixture;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;

/**
 * A handler that changes one aggregate: it names its repository twice, to save or to remove the same organization.
 */
final readonly class SavesOrRemovesOneOrganizationHandler
{
    public function __construct(private OrganizationRepository $organizations)
    {
    }

    public function __invoke(OrganizationId $id, bool $forget): void
    {
        $organization = $this->organizations->get($id);

        if ($forget) {
            $this->organizations->remove($organization);
        } else {
            $this->organizations->save($organization);
        }
    }
}
