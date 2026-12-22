<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Event;

final readonly class CampaignErased
{
    public function __construct(
        public string $accountId,
        public string $campaignId,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
