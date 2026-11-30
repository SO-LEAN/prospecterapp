<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultContactTags;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultContactTagsOutput extends OutputPort
{
    public function present(ContactTagsResponse $contact): void;
}
