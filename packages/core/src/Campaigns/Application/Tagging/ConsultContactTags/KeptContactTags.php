<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultContactTags;

use Prospecter\Core\Campaigns\Application\Tagging\ContactTagsResponse;

final class KeptContactTags implements ConsultContactTagsOutput
{
    public private(set) ?ContactTagsResponse $contact = null;

    public function present(ContactTagsResponse $contact): void
    {
        $this->contact = $contact;
    }
}
