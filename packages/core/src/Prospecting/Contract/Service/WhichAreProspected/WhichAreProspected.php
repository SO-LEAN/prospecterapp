<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected;

final readonly class WhichAreProspected
{
    /**
     * @param list<string> $organizationIds
     */
    public function __construct(
        public array $organizationIds,
        public string $accountId,
    ) {
    }
}
