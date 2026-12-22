<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Rule;

use Prospecter\Core\Campaigns\Domain\Model\CampaignIntent;
use Prospecter\Core\Campaigns\Domain\Model\CampaignStatus;

final class CampaignPossibilities
{
    /**
     * @return list<CampaignIntent>
     */
    #[\NoDiscard]
    public static function given(CampaignStatus $status, bool $hasRecipients): array
    {
        return match ($status) {
            CampaignStatus::Draft => [CampaignIntent::ReviseCampaign, CampaignIntent::DiscardCampaign, CampaignIntent::FreezeCampaign, CampaignIntent::SetDailyCap],
            CampaignStatus::Frozen => [CampaignIntent::ReviseCampaign, CampaignIntent::DiscardCampaign, CampaignIntent::AddRecipients, CampaignIntent::RemoveRecipient, CampaignIntent::SetDailyCap, ...($hasRecipients ? [CampaignIntent::StartCampaign] : [])],
            CampaignStatus::Started => [CampaignIntent::RunCampaign, CampaignIntent::StopCampaign, CampaignIntent::SetDailyCap],
            CampaignStatus::Stopped, CampaignStatus::Ended => [],
        };
    }
}
