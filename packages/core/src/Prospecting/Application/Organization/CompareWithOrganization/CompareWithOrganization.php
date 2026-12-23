<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompareWithOrganization;

final readonly class CompareWithOrganization
{
    /**
     * @param list<string> $links
     */
    public function __construct(
        public string $id,
        public ?string $siret,
        public array $links,
        public ?string $website,
        public ?string $email,
        public ?string $phoneNumber,
    ) {
    }
}
