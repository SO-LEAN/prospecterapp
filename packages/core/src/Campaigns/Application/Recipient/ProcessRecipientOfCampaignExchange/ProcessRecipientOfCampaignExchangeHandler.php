<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Recipient\ProcessRecipientOfCampaignExchange;

use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\RecipientOutcome;
use Prospecter\Core\Campaigns\Domain\Repository\CampaignRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class ProcessRecipientOfCampaignExchangeHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private CampaignRepository $campaigns,
        private Events $events,
    ) {
    }

    public function __invoke(ProcessRecipientOfCampaignExchange $command): void
    {
        $campaign = $this->campaigns->find(new AccountId($command->accountId), new CampaignId($command->campaignId));

        if (null !== $campaign) {
            $campaign->process(new ContactId($command->contactId), $command->exchangeId, self::outcomeOf($command->outcome), $command->executedAt);
            $this->campaigns->save($campaign);
            $this->publishWhatHappenedTo($campaign);
        }
    }

    private static function outcomeOf(string $outcome): RecipientOutcome
    {
        return 'missed' === $outcome ? RecipientOutcome::Missed : RecipientOutcome::Done;
    }
}
