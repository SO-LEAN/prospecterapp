<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ForgetErasedCampaign;

use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The operations erased a campaign. Each exchange logged for it is told so, and forgets it by its own command
 * (ForgetCampaignOfExchange), because one transaction holds a bounded number of writes (ADR 0095). Nothing is saved
 * here.
 */
final readonly class ForgetErasedCampaignHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private ExchangeRepository $exchanges,
        private Events $events,
    ) {
    }

    public function __invoke(ForgetErasedCampaign $command): void
    {
        foreach ($this->exchanges->ofCampaign(new AccountId($command->accountId), new CampaignId($command->campaignId)) as $exchange) {
            $exchange->campaignErased($command->executedAt);
            $this->publishWhatHappenedTo($exchange);
        }
    }
}
