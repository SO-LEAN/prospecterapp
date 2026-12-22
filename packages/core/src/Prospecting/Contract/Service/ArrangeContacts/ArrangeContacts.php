<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts;

/**
 * Lists the asker's account's contacts in a slice after the cursor `after`, a person's id (ADR 0049). `asOf` is the
 * moment of reading, on the asker's clock: a temperature cools down with it. Another context may give the persons it
 * found by their name: only those are listed.
 */
final readonly class ArrangeContacts
{
    /**
     * @param string            $order        newest puts the contact Prospecting knew most recently first, warmest the
     *                                        warmest, coldest the coldest
     * @param list<string>      $temperatures only the contacts with one of these temperatures, none keeps them all
     * @param list<string>|null $personIds    only these persons, none lists every contact of the account
     */
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $asOf,
        public string $order = 'newest',
        public array $temperatures = [],
        public bool $withoutOthersContacts = false,
        public ?string $after = null,
        public int $max = 20,
        public ?array $personIds = null,
    ) {
    }
}
