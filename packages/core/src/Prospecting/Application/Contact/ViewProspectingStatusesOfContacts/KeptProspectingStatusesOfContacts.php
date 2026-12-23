<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewProspectingStatusesOfContacts;

final class KeptProspectingStatusesOfContacts implements ViewProspectingStatusesOfContactsOutput
{
    /**
     * @var array<string, string>
     */
    public private(set) array $statuses;

    /**
     * @param array<string, string> $statuses a value of `ProspectingStatus` by person id, with every person asked about
     */
    public function present(array $statuses): void
    {
        $this->statuses = $statuses;
    }
}
