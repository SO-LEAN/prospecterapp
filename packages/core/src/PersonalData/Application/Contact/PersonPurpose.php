<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact;

final readonly class PersonPurpose
{
    public function __construct(
        public string $personId,
        public string $accountId,
        public string $purpose,
    ) {
    }
}
