<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizations;

/**
 * Asks for the names of these organizations of an account (ADR 0089, 0263). The query asks about a set. A single
 * organization is a set of one.
 */
final readonly class NameOrganizations
{
    /**
     * @param list<string> $organizationIds
     */
    public function __construct(
        public string $accountId,
        public array $organizationIds,
    ) {
    }
}
