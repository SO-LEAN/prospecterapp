<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\NameContacts;

/**
 * The title is `ms`, `mr`, or `x` while it is unknown. The phone is in E.164.
 */
final readonly class ContactNameResponse
{
    public function __construct(
        public string $personId,
        public ?string $firstName,
        public ?string $lastName,
        public string $title,
        public ?string $jobTitle,
        public ?string $email = null,
        public ?string $phoneNumber = null,
    ) {
    }
}
