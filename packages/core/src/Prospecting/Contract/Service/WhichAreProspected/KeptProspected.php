<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected;

final class KeptProspected implements WhichAreProspectedOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $organizationIds = [];

    /**
     * @param list<string> $organizationIds
     */
    public function present(array $organizationIds): void
    {
        $this->organizationIds = $organizationIds;
    }
}
