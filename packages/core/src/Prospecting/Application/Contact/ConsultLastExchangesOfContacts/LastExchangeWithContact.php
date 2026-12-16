<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultLastExchangesOfContacts;

/**
 * The last exchange held with a contact, done or missed: when it happened, and its channel, a value of `Channel`.
 */
final readonly class LastExchangeWithContact
{
    public function __construct(
        public \DateTimeImmutable $at,
        public string $channel,
    ) {
    }
}
