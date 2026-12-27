<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Recipient\ListCampaignRecipients;

final readonly class ListCampaignRecipients
{
    public function __construct(
        public string $memberId,
        public string $campaignId,
    ) {
    }
}
