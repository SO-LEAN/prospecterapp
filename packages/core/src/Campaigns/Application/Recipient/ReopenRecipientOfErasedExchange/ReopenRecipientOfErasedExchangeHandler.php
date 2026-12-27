<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Recipient\ReopenRecipientOfErasedExchange;

use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Repository\CampaignRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class ReopenRecipientOfErasedExchangeHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private CampaignRepository $campaigns,
        private Events $events,
    ) {
    }

    public function __invoke(ReopenRecipientOfErasedExchange $command): void
    {
        $campaign = $this->campaigns->find(new AccountId($command->accountId), new CampaignId($command->campaignId));

        if (null === $campaign) {
            return;
        }

        if ($command->erasedWithItsOrganization) {
            $campaign->forgetExchangeGoneWithItsOrganization($command->exchangeId, $command->executedAt);
        } else {
            $campaign->reopenAfterErasureOf($command->exchangeId, $command->executedAt);
        }

        $this->campaigns->save($campaign);
        $this->publishWhatHappenedTo($campaign);
    }
}
