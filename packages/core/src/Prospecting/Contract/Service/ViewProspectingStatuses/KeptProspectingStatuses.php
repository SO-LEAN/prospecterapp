<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewProspectingStatuses;

/**
 * Keeps the answer as it is, for a client that reads it instead of showing it (ADR 0085).
 */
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
