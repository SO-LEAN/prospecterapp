<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\SearchOrganizationsByTags;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface SearchOrganizationsByTagsOutput extends OutputPort
{
    public function present(TaggedOrganizationPage $page): void;
}
