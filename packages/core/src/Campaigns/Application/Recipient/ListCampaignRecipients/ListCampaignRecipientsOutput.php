<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Recipient\ListCampaignRecipients;

use Prospecter\Core\Campaigns\Application\CampaignSheet;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ListCampaignRecipientsOutput extends OutputPort
{
    public function present(CampaignSheet $campaign): void;
}
