<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichOrganizationsHaveTheseEmails;

final class KeptOrganizationsByEmail implements WhichOrganizationsHaveTheseEmailsOutput
{
    /**
     * @var array<string, string>
     */
    public private(set) array $organizations = [];

    /**
     * @param array<string, string> $organizations
     */
    public function present(array $organizations): void
    {
        $this->organizations = $organizations;
    }
}
