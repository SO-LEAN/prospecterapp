<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Campaigns\Contract\Event\CampaignErased;
use Prospecter\Core\Prospecting\Application\Exchange\ForgetErasedCampaign\ForgetErasedCampaign;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class ForgetErasedCampaignPolicy implements Policy
{
    public function __invoke(CampaignErased $event): ForgetErasedCampaign
    {
        return new ForgetErasedCampaign(
            accountId: $event->accountId,
            campaignId: $event->campaignId,
            executedAt: $event->occurredAt,
        );
    }
}
