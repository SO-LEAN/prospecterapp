<?php

declare(strict_types=1);

namespace App\Prospecting\AntiCorruption;

use Prospecter\Core\Campaigns\Contract\Service\WhichRecipientsArePending\KeptPendingRecipients;
use Prospecter\Core\Campaigns\Contract\Service\WhichRecipientsArePending\WhichRecipientsArePending;
use Prospecter\Core\Campaigns\Contract\Service\WhichRecipientsArePending\WhichRecipientsArePendingService;
use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\RecipientInCampaign;
use Prospecter\Core\Prospecting\Domain\Port\CampaignRecipients;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class CampaignsCampaignRecipients implements CampaignRecipients
{
    public function __construct(private WhichRecipientsArePendingService $whichRecipientsArePendingService)
    {
    }

    public function recipientIn(CampaignId $campaign, ContactId $contact, AccountId $accountId): ?RecipientInCampaign
    {
        $kept = new KeptPendingRecipients();
        ($this->whichRecipientsArePendingService)(new WhichRecipientsArePending($accountId->value, $campaign->value, [$contact->value]), $kept);
        $answered = $kept->campaign;

        return null === $answered ? null : new RecipientInCampaign(
            $campaign,
            $contact,
            Channel::from($answered->channel),
            $answered->started,
            in_array($contact->value, $answered->recipientIds, true),
            in_array($contact->value, $answered->pendingIds, true),
        );
    }
}
