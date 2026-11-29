<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\ListCampaigns;

use Prospecter\Core\Campaigns\Application\CampaignSheet;

final class KeptCampaigns implements ListCampaignsOutput
{
    /**
     * @var list<CampaignSheet>
     */
    public private(set) array $campaigns = [];
    /**
     * @var array<string, int>
     */
    public private(set) array $targeted = [];
    /**
     * @var list<string>
     */
    public private(set) array $messageVariables = [];

    public function present(array $campaigns, array $targeted, array $messageVariables): void
    {
        $this->campaigns = $campaigns;
        $this->targeted = $targeted;
        $this->messageVariables = $messageVariables;
    }
}
