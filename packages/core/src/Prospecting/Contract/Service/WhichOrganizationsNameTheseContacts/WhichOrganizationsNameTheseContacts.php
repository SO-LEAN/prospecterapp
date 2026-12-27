<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichOrganizationsNameTheseContacts;

final readonly class WhichOrganizationsNameTheseContacts
{
    /**
     * @param list<string> $personIds
     */
    public function __construct(
        public string $accountId,
        public array $personIds,
    ) {
    }
}
