<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\RenderCampaignMessage;

final readonly class RenderCampaignMessage
{
    public function __construct(
        public string $memberId,
        public string $campaignId,
        public string $contactId,
    ) {
    }
}
