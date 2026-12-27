<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\CompleteContact;

final readonly class CompleteContact
{
    /**
     * @param list<string> $links the addresses
     */
    public function __construct(
        public string $readerId,
        public string $id,
        public string $title,
        public ?string $jobTitle,
        public ?string $email,
        public ?string $phoneNumber,
        public array $links,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
