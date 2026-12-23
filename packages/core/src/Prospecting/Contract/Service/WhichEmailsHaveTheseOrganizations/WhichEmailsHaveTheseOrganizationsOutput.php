<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichEmailsHaveTheseOrganizations;

interface WhichEmailsHaveTheseOrganizationsOutput
{
    /**
     * @param array<string, ?string> $emails by organization id, null when it has none
     */
    public function present(array $emails): void;
}
