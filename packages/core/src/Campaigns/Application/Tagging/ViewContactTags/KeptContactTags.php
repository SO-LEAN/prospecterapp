<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewContactTags;

use Prospecter\Core\Campaigns\Application\Port\ContactTagSources;

final class KeptContactTags implements ViewContactTagsOutput
{
    public private(set) ?ContactTagSources $contact = null;

    public function present(ContactTagSources $contact): void
    {
        $this->contact = $contact;
    }
}
