<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompleteOrganization;

final readonly class CompleteOrganization
{
    /**
     * @param list<string> $links
     */
    public function __construct(
        public string $prospectorId,
        public string $id,
        public ?string $siret,
        public array $links,
        public ?string $website,
        public ?string $email,
        public ?string $phoneNumber,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
