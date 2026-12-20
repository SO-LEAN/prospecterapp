<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\ListCampaigns;

use Prospecter\Core\Campaigns\Application\Campaign\CampaignList;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ListCampaignsOutput extends OutputPort
{
    public function present(CampaignList $campaigns): void;
}
