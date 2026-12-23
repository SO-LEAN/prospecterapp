<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Event;

/**
 * Its first version gives a present exchange no status. Its second names neither the contact nor the campaign
 * (ADR 0145). Its third does not say whether an absent exchange went with its organization (ADR 0155).
 */
final readonly class ExchangeFactsChanged
{
    /**
     * @param string|null $status `planned`, `done`, `missed` or `cancelled`
     */
    public function __construct(
        public string $accountId,
        public string $exchangeId,
        public int $revision,
        public bool $present,
        public ?string $status,
        public ?\DateTimeImmutable $notedAt,
        public \DateTimeImmutable $occurredAt,
        public ?string $contactId = null,
        public ?string $campaignId = null,
        public bool $erasedWithItsOrganization = false,
    ) {
    }
}
