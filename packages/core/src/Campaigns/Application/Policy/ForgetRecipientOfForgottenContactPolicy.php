<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Policy;

use Prospecter\Core\Campaigns\Application\CampaignSheet;
use Prospecter\Core\Campaigns\Application\Port\CampaignSheetRetriever;
use Prospecter\Core\Campaigns\Application\Recipient\ForgetRecipientOfForgottenContact\ForgetRecipientOfForgottenContact;
use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * When PersonalData forgets a contact, the contact leaves the campaigns that keep it as a recipient, one command per
 * campaign (ADR 0243).
 */
final readonly class ForgetRecipientOfForgottenContactPolicy implements Policy
{
    public function __construct(private CampaignSheetRetriever $campaigns)
    {
    }

    /**
     * @return array<string, ForgetRecipientOfForgottenContact> by campaign
     */
    public function __invoke(ContactForgotten $event): array
    {
        $commands = [];

        foreach ($this->campaignsKeeping($event) as $campaign) {
            $commands[$campaign->id] = new ForgetRecipientOfForgottenContact(
                accountId: $event->accountId,
                campaignId: $campaign->id,
                contactId: $event->personId,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }

    /**
     * @return list<CampaignSheet> the account's campaigns that list the contact among their recipients
     */
    private function campaignsKeeping(ContactForgotten $event): array
    {
        $campaigns = $this->campaigns->ofAccount(new AccountId($event->accountId));

        return array_values(array_filter($campaigns, static fn (CampaignSheet $campaign): bool => isset($campaign->recipients[$event->personId])));
    }
}
