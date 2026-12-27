<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected;

interface WhichAreProspectedService
{
    public function __invoke(WhichAreProspected $query, WhichAreProspectedOutput $output): void;
}
