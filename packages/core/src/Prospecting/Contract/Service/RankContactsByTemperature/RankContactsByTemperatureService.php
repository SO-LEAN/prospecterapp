<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature;

/**
 * A service Prospecting offers the other contexts (ADR 0045, 0089). It refuses nothing.
 */
interface RankContactsByTemperatureService
{
    public function __invoke(RankContactsByTemperature $query, RankContactsByTemperatureOutput $output): void;
}
