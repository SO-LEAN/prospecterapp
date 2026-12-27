<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ListOrganizationFacts;

final readonly class OrganizationFactsResponse
{
    private const int NO_REVISION = 0;

    /**
     * @param list<string> $contacts
     */
    public function __construct(
        public string $organizationId,
        public int $revision,
        public bool $present,
        public bool $located,
        public array $contacts,
        public ?string $municipalityCode,
        public ?string $country,
    ) {
    }

    public static function absent(string $organizationId): self
    {
        return new self($organizationId, self::NO_REVISION, false, false, [], null, null);
    }
}
