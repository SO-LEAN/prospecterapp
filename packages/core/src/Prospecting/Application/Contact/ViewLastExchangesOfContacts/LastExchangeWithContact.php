<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts;

final readonly class LastExchangeWithContact
{
    /**
     * @param string $channel a `Channel` value
     */
    public function __construct(
        public \DateTimeImmutable $at,
        public string $channel,
    ) {
    }
}
