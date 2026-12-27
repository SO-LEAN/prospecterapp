<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\TrackContactFollowUp;

final readonly class TrackContactFollowUp
{
    /**
     * @param string|null $exchangeId read by its key, because the contact's timeline may not show the change yet;
     *                                none when the account's knowledge of the contact changes
     */
    public function __construct(
        public string $accountId,
        public string $contactId,
        public ?string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
