<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\TrackContactFollowUp;

final readonly class TrackContactFollowUp
{
    /**
     * @param string|null $exchangeId the exchange whose change asks for it, read by its key rather than from the
     *                                contact's timeline, which may not show the change yet; none when the account's
     *                                knowledge of the contact changes
     */
    public function __construct(
        public string $accountId,
        public string $contactId,
        public ?string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
