<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Event;

/**
 * Its first version names no contact. Its first two versions give no municipality code and no country (ADR 0142).
 */
final readonly class OrganizationFactsChanged
{
    /**
     * @param list<string>|null $contacts
     * @param string|null       $municipalityCode the municipality's INSEE code
     */
    public function __construct(
        public string $accountId,
        public string $organizationId,
        public int $revision,
        public bool $present,
        public bool $located,
        public ?array $contacts,
        public ?string $municipalityCode,
        public ?string $country,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
