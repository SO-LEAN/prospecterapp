<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\ViewCampaign;

use Prospecter\Core\Campaigns\Application\Campaign\CampaignDetail;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewCampaignOutput extends OutputPort
{
    public function present(CampaignDetail $campaign): void;
}
