<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Calendar\PushExchange;

use Prospecter\Core\Connectors\Application\Calendar\CalendarPusher;
use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class PushExchangeHandler implements CommandHandler
{
    public function __construct(private CalendarPusher $pusher)
    {
    }

    public function __invoke(PushExchange $command): void
    {
        $this->pusher->follow(new ExchangeId($command->exchangeId), new AccountId($command->accountId), null, $command->executedAt);
    }
}
