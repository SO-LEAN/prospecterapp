<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ConsultProspectingStatuses;

/**
 * Asks where the account stands with these organizations and these contacts (ADR 0089). The query asks about a set.
 */
final readonly class ConsultProspectingStatuses
{
    /**
     * @param list<string> $organizationIds
     * @param list<string> $contactIds
     */
    public function __construct(
        public string $accountId,
        public array $organizationIds,
        public array $contactIds,
    ) {
    }
}
