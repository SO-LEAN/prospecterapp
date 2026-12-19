<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature;

/**
 * A service Prospecting offers the other contexts (ADR 0045, 0089, 0217): it keeps the contacts with the temperatures
 * asked, and ranks them. It refuses a member who is no prospector (UnknownProspector).
 */
interface RankContactsByTemperatureService
{
    public function __invoke(RankContactsByTemperature $query, RankContactsByTemperatureOutput $output): void;
}
