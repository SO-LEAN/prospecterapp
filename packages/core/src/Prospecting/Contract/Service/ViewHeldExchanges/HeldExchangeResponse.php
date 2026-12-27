<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges;

final readonly class HeldExchangeResponse
{
    /**
     * @param string       $status          `planned`, `done`, `missed` or `cancelled`
     * @param string       $channel         `call`, `sms`, `email`, `linkedIn`, `malt`, `meeting`, `videoCall` or `other`
     * @param list<string> $organizationIds the first one first
     */
    public function __construct(
        public string $exchangeId,
        public string $holderId,
        public string $status,
        public string $channel,
        public \DateTimeImmutable $startsAt,
        public ?int $durationInMinutes,
        public ?string $place,
        public ?string $link,
        public bool $linkRequested,
        public ?string $contactId,
        public ?string $organizationId,
        public ?string $organizationName,
        public bool $bookedByLink = false,
        public array $organizationIds = [],
    ) {
    }
}
