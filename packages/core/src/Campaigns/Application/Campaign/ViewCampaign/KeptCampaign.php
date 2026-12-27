<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\ViewCampaign;

use Prospecter\Core\Campaigns\Application\Campaign\CampaignDetail;

final class KeptCampaign implements ViewCampaignOutput
{
    public private(set) ?CampaignDetail $campaign = null;

    public function present(CampaignDetail $campaign): void
    {
        $this->campaign = $campaign;
    }
}
