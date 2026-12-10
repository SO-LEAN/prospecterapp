<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

use Prospecter\Core\Sales\Domain\Exception\UnknownOrganization;

/**
 * An organization an opportunity names, with the name Prospecting gave it when the opportunity was opened or revised.
 * The opportunity shows that name once the account no longer prospects the organization (ADR 0263).
 */
final readonly class DealParty
{
    public function __construct(
        public OrganizationId $id,
        public string $name,
    ) {
    }

    /**
     * The organization with its current name, or else with the name the opportunity kept for it.
     *
     * @param array<string, string> $names the name of each organization the account prospects, by its id
     *
     * @throws UnknownOrganization when the account does not prospect it and the opportunity kept no name for it
     */
    public static function named(OrganizationId $organization, array $names, ?self $kept = null): self
    {
        $keptName = null !== $kept && $kept->id->equals($organization) ? $kept->name : null;

        return new self($organization, $names[$organization->value] ?? $keptName ?? throw UnknownOrganization::identifiedBy($organization));
    }
}
