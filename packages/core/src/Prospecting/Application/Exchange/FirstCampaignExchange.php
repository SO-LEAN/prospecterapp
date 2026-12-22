<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange;

/**
 * A contact's first exchange in a campaign: the contact, and the moment that exchange happens (ADR 0195, 0261).
 */
final readonly class FirstCampaignExchange
{
    public function __construct(
        public string $contactId,
        public \DateTimeImmutable $at,
    ) {
    }
}
