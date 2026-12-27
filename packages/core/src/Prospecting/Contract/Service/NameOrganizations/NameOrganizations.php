<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizations;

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
