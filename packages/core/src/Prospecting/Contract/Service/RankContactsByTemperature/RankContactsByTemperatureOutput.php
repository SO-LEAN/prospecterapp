<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature;

interface RankContactsByTemperatureOutput
{
    /**
     * @param list<string> $personIds the persons kept, in the order asked
     */
    public function present(array $personIds): void;
}
