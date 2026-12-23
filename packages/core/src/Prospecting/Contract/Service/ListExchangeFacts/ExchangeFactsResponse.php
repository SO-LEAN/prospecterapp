<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ListExchangeFacts;

final readonly class ExchangeFactsResponse
{
    private const int NO_REVISION = 0;

    /**
     * @param string|null $status `planned`, `done`, `missed` or `cancelled`
     */
    public function __construct(
        public string $exchangeId,
        public int $revision,
        public bool $present,
        public ?string $status,
        public ?\DateTimeImmutable $notedAt,
        public ?string $contactId = null,
        public ?string $campaignId = null,
        public bool $erasedWithItsOrganization = false,
    ) {
    }

    public static function absent(string $exchangeId, ?string $contactId = null, ?string $campaignId = null, bool $withItsOrganization = false): self
    {
        return new self($exchangeId, self::NO_REVISION, false, null, null, $contactId, $campaignId, $withItsOrganization);
    }
}
