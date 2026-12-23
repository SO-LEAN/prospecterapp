<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\CollectContact;

use Prospecter\Core\SharedKernel\Application\Handler\Addition;

final readonly class CollectContact implements Addition
{
    /**
     * @param list<string> $links           the addresses
     * @param list<string> $organizationIds
     */
    public function __construct(
        public string $readerId,
        public string $id,
        public ?string $firstName,
        public ?string $lastName,
        public string $title,
        public ?string $jobTitle,
        public ?string $email,
        public ?string $phoneNumber,
        public ?string $language,
        public array $links,
        public array $organizationIds,
        public \DateTimeImmutable $executedAt,
        public bool $byAnAI = false,
    ) {
    }
}
