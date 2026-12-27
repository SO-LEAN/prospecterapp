<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewOrganizationTags;

use Prospecter\Core\Campaigns\Application\Port\OrganizationTagSources;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewOrganizationTagsOutput extends OutputPort
{
    /**
     * @param list<OrganizationTagSources> $organizations one per organization requested, in the order requested
     */
    public function present(array $organizations): void;
}
