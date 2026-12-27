<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\RenderCampaignMessage;

final readonly class CampaignMessage
{
    public function __construct(
        public string $campaignId,
        public string $contactId,
        public ?string $subject,
        public string $text,
    ) {
    }
}
