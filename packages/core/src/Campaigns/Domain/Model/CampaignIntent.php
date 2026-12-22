<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

enum CampaignIntent
{
    case ReviseCampaign;
    case DiscardCampaign;
    case FreezeCampaign;
    case AddRecipients;
    case RemoveRecipient;
    case StartCampaign;
    case StopCampaign;
    case RunCampaign;
    case SetDailyCap;
}
