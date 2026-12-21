<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Recipient\ListCampaignRecipients;

use Prospecter\Core\Campaigns\Application\CampaignSheet;

final class KeptCampaignRecipients implements ListCampaignRecipientsOutput
{
    public private(set) ?CampaignSheet $campaign = null;

    public function present(CampaignSheet $campaign): void
    {
        $this->campaign = $campaign;
    }
}
