<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ProposeOrganizationToAttach;

final class KeptProposedOrganization implements ProposeOrganizationToAttachOutput
{
    public private(set) ?ProposedOrganization $organization = null;

    public function present(?ProposedOrganization $organization): void
    {
        $this->organization = $organization;
    }
}
