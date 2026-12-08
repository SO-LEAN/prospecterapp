<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichContactsHaveExchangesOfCampaign;

/**
 * A contact's first exchange in the campaign: the contact, and the moment that exchange happens (ADR 0261).
 */
final readonly class ContactFirstExchange
{
    public function __construct(
        public string $contactId,
        public \DateTimeImmutable $at,
    ) {
    }
}
