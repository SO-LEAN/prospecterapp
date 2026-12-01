<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Recipient\ForgetRecipientOfForgottenContact;

use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Repository\CampaignRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * A contact that PersonalData forgot leaves a frozen campaign that keeps it, even as its last recipient. A started
 * campaign keeps the contact as erased, and ends once nobody is left to handle. The policy sends one command per
 * campaign (ADR 0243). A campaign erased since, or that no longer keeps the contact, is left as it is.
 */
final readonly class ForgetRecipientOfForgottenContactHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private CampaignRepository $campaigns,
        private Events $events,
    ) {
    }

    public function __invoke(ForgetRecipientOfForgottenContact $command): void
    {
        $contact = new ContactId($command->contactId);
        $campaign = $this->campaigns->find(new AccountId($command->accountId), new CampaignId($command->campaignId));

        if (true === $campaign?->hasRecipient($contact)) {
            $campaign->forget($contact, $command->executedAt);
            $this->campaigns->save($campaign);
            $this->publishWhatHappenedTo($campaign);
        }
    }
}
