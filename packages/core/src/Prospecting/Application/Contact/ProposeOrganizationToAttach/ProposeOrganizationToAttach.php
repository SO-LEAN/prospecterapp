<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ProposeOrganizationToAttach;

final readonly class ProposeOrganizationToAttach
{
    public function __construct(
        public string $prospectorId,
        public string $contactId,
    ) {
    }
}
