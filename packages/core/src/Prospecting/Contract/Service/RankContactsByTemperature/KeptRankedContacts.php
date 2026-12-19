<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature;

/**
 * Keeps the answer as it is, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptRankedContacts implements RankContactsByTemperatureOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $personIds = [];

    public function present(array $personIds): void
    {
        $this->personIds = $personIds;
    }
}
