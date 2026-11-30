<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\SearchOrganizationsByTags;

final class KeptTaggedOrganizationPage implements SearchOrganizationsByTagsOutput
{
    public private(set) ?TaggedOrganizationPage $page = null;

    public function present(TaggedOrganizationPage $page): void
    {
        $this->page = $page;
    }
}
