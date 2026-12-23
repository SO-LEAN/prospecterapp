<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizationsOfContacts;

/**
 * An attachment recorded before Prospecting kept its date has none (ADR 0144).
 */
final readonly class OrganizationOfContactResponse
{
    public function __construct(
        public string $id,
        public string $fullName,
        public ?\DateTimeImmutable $attachedAt,
    ) {
    }
}
