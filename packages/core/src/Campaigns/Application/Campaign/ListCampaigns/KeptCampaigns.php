<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\ListCampaigns;

use Prospecter\Core\Campaigns\Application\Campaign\CampaignList;

final class KeptCampaigns implements ListCampaignsOutput
{
    public private(set) ?CampaignList $campaigns = null;

    public function present(CampaignList $campaigns): void
    {
        $this->campaigns = $campaigns;
    }
}
