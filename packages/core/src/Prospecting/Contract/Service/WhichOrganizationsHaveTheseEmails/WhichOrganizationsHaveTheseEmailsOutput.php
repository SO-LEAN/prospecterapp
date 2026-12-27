<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichOrganizationsHaveTheseEmails;

interface WhichOrganizationsHaveTheseEmailsOutput
{
    /**
     * @param array<string, string> $organizations organization ids by address in lower case
     */
    public function present(array $organizations): void;
}
