<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Port;

use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\RecipientInCampaign;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface CampaignRecipients
{
    public function recipientIn(CampaignId $campaign, ContactId $contact, AccountId $accountId): ?RecipientInCampaign;
}
