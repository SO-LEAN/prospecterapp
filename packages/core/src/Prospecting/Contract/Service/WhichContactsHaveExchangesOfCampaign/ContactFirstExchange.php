<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichContactsHaveExchangesOfCampaign;

final readonly class ContactFirstExchange
{
    public function __construct(
        public string $contactId,
        public \DateTimeImmutable $at,
    ) {
    }
}
