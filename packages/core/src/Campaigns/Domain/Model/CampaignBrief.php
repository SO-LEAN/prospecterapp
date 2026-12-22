<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

final readonly class CampaignBrief
{
    public function __construct(
        public CampaignName $name,
        public Targeting $targeting,
        public MessageTemplate $message,
    ) {
    }
}
