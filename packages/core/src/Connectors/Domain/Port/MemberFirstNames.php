<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Port;

interface MemberFirstNames
{
    /**
     * None when PersonalData does not present the person, or knows no first name.
     */
    public function firstNameOf(string $personId): ?string;
}
