<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Event;

/**
 * An integration event published to the other contexts (ADR 0046, 0047). The operations erased an account's campaign,
 * whatever its status.
 */
final readonly class CampaignErased
{
    public function __construct(
        public string $accountId,
        public string $campaignId,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
