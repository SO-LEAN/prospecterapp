<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application;

use Prospecter\Core\SharedKernel\Application\Response\ExternalLink;
use Prospecter\Core\SharedKernel\Application\Response\FileResponse;

final readonly class PersonCard
{
    /**
     * @param list<ExternalLink>      $links              a single link of stars when masked
     * @param list<PossibleDuplicate> $possibleDuplicates
     * @param list<string>            $possibleIntents    `PersonIntent` names
     */
    public function __construct(
        public string $id,
        public bool $masked,
        public ?string $firstName,
        public ?string $lastName,
        public string $title,
        public ?string $jobTitle,
        public ?string $email,
        public ?string $phoneNumber,
        public ?string $language,
        public array $links,
        public array $possibleDuplicates,
        public ?FileResponse $picture,
        public array $possibleIntents,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $modifiedAt,
        public bool $createdByAnAI = false,
    ) {
    }
}
