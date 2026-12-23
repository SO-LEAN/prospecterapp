<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts;

final readonly class ArrangeContacts
{
    /**
     * @param \DateTimeImmutable $asOf         on the asker's clock
     * @param string             $order        `newest`, `warmest` or `coldest`
     * @param list<string>       $temperatures empty keeps them all
     * @param string|null        $after        a person's id (ADR 0049)
     * @param list<string>|null  $personIds    null lists every contact of the account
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
