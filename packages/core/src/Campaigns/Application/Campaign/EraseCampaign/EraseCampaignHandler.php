<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\EraseCampaign;

use Prospecter\Core\Campaigns\Domain\Exception\UnknownCampaign;
use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Repository\CampaignRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The operations erase an account's campaign, whatever its status. They do so to clean up a test, or on a person's
 * request under the GDPR. No member does this, because the application never deletes a started campaign.
 */
final readonly class EraseCampaignHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private CampaignRepository $campaigns,
        private Events $events,
    ) {
    }

    /**
     * @throws UnknownCampaign
     */
    public function __invoke(EraseCampaign $command): void
    {
        $campaign = $this->campaigns->get(new AccountId($command->accountId), new CampaignId($command->campaignId));
        $campaign->erase($command->executedAt);
        $this->campaigns->remove($campaign);
        $this->publishWhatHappenedTo($campaign);
    }
}
