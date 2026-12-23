<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected;

interface WhichAreProspectedOutput
{
    /**
     * @param list<string> $organizationIds
     */
    public function present(array $organizationIds): void;
}
