<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewContactTags;

use Prospecter\Core\Campaigns\Application\Port\ContactTagSources;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewContactTagsOutput extends OutputPort
{
    public function present(ContactTagSources $contact): void;
}
