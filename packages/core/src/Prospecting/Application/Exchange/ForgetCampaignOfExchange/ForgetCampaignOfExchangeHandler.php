<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ForgetCampaignOfExchange;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;

/**
 * An exchange forgets the campaign the operations erased. It stays in its timelines. An exchange erased meanwhile has
 * nothing left to forget.
 */
final readonly class ForgetCampaignOfExchangeHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private ExchangeRepository $exchanges,
        private Events $events,
    ) {
    }

    public function __invoke(ForgetCampaignOfExchange $command): void
    {
        try {
            $exchange = $this->exchanges->get(new ExchangeId($command->exchangeId));
        } catch (UnknownExchange) {
            return;
        }

        $exchange->forgetCampaign($command->executedAt);
        $this->exchanges->save($exchange);
        $this->publishWhatHappenedTo($exchange);
    }
}
