<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultOrganizationTags;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultOrganizationTagsOutput extends OutputPort
{
    /**
     * @param list<OrganizationTagsResponse> $organizations those the account prospects, in the order requested
     */
    public function present(array $organizations): void;
}
