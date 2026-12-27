<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewProspectingStatusesOfContacts;

final readonly class ViewProspectingStatusesOfContacts
{
    /**
     * @param list<string> $personIds
     */
    public function __construct(
        public string $prospectorId,
        public array $personIds,
    ) {
    }
}
