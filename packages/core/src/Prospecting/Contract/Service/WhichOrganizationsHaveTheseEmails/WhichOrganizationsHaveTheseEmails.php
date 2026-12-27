<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichOrganizationsHaveTheseEmails;

final readonly class WhichOrganizationsHaveTheseEmails
{
    /**
     * @param list<string> $emails
     */
    public function __construct(
        public array $emails,
        public string $accountId,
    ) {
    }
}
