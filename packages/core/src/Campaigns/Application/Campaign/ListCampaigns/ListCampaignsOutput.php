<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\ListCampaigns;

use Prospecter\Core\Campaigns\Application\CampaignSheet;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ListCampaignsOutput extends OutputPort
{
    /**
     * @param list<CampaignSheet> $campaigns        newest first
     * @param array<string, int>  $targeted         the count of contacts each campaign targets, by campaign id
     * @param list<string>        $messageVariables the names of the variables a campaign's message can hold
     */
    public function present(array $campaigns, array $targeted, array $messageVariables): void;
}
