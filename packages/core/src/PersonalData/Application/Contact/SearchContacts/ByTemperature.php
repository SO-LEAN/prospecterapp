<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\SearchContacts;

/**
 * Ranks the contacts by how warm the account's relation with them is. Prospecting knows the temperatures. `asOf` is
 * the moment of reading, on the reader's clock: a temperature cools down with it.
 */
final readonly class ByTemperature
{
    /**
     * @param string       $order        newest keeps the newest first, warmest puts the warmest first, coldest the coldest
     * @param list<string> $temperatures only the contacts with one of these temperatures, none keeps them all
     */
    public function __construct(
        public \DateTimeImmutable $asOf,
        public string $order = 'newest',
        public array $temperatures = [],
    ) {
    }
}
