<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultTemperaturesOfContacts;

/**
 * Reads each contact's temperature in one query, for a screen that shows many contacts. `asOf` is the moment of
 * reading, on the reader's clock: a temperature cools down with it.
 */
final readonly class ConsultTemperaturesOfContacts
{
    /**
     * @param list<string> $personIds
     */
    public function __construct(
        public string $prospectorId,
        public \DateTimeImmutable $asOf,
        public array $personIds,
    ) {
    }
}
