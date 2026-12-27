<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewProspectingStatuses;

final class KeptProspectingStatuses implements ViewProspectingStatusesOutput
{
    /** @var array<string, string> */
    public private(set) array $organizations = [];

    /** @var array<string, string> */
    public private(set) array $contacts = [];

    /**
     * @param array<string, string> $organizations
     * @param array<string, string> $contacts
     */
    public function present(array $organizations, array $contacts): void
    {
        $this->organizations = $organizations;
        $this->contacts = $contacts;
    }
}
