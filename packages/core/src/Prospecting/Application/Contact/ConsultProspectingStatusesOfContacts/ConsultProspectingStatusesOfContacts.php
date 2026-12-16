<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultProspectingStatusesOfContacts;

/**
 * Reads each contact's prospecting status in one query, for a screen that shows many contacts.
 */
final readonly class ConsultProspectingStatusesOfContacts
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
