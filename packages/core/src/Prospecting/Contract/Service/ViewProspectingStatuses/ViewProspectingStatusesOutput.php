<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewProspectingStatuses;

interface ViewProspectingStatusesOutput
{
    /**
     * @param array<string, string> $organizations a `ProspectingStatus` value by organization id
     * @param array<string, string> $contacts      a `ProspectingStatus` value by contact id
     */
    public function present(array $organizations, array $contacts): void;
}
