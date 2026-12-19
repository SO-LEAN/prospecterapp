<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts;

/**
 * Reads the last exchange held with each contact in one query, for a screen that shows many contacts.
 */
final readonly class ViewLastExchangesOfContacts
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
