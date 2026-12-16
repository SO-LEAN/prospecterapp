<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ConsultProspectingStatuses;

interface ConsultProspectingStatusesOutput
{
    /**
     * @param array<string, string> $organizations a value of `ProspectingStatus` by organization id, for every
     *                                             organization asked
     * @param array<string, string> $contacts      a value of `ProspectingStatus` by contact id, for every contact asked
     */
    public function present(array $organizations, array $contacts): void;
}
