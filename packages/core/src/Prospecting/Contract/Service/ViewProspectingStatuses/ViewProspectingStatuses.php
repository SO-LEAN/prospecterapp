<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewProspectingStatuses;

final readonly class ViewProspectingStatuses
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
