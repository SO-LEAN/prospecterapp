<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ProposeOrganizationToAttach;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ProposeOrganizationToAttachOutput extends OutputPort
{
    public function present(?ProposedOrganization $organization): void;
}
