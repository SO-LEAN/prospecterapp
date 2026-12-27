<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Calendar\PushUpcomingExchanges;

use Prospecter\Core\Connectors\Application\Calendar\CalendarPusher;
use Prospecter\Core\Connectors\Domain\Model\HeldExchange;
use Prospecter\Core\Connectors\Domain\Port\HeldExchanges;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The push takes the soonest exchanges, at most as many as one unit of work writes (ADR 0133).
 */
final readonly class PushUpcomingExchangesHandler implements CommandHandler
{
    private const int MOST_EXCHANGES_PUSHED_AT_ONCE = 40;

    public function __construct(
        private HeldExchanges $exchanges,
        private CalendarPusher $pusher,
    ) {
    }

    public function __invoke(PushUpcomingExchanges $command): void
    {
        $upcoming = array_filter(
            $this->exchanges->plannedBy(new AccountId($command->accountId), new MemberId($command->memberId), $command->executedAt),
            static fn (HeldExchange $exchange): bool => $exchange->belongsInTheCalendar(),
        );

        foreach (array_slice($upcoming, 0, self::MOST_EXCHANGES_PUSHED_AT_ONCE) as $exchange) {
            $this->pusher->push($exchange, null, $command->executedAt);
        }
    }
}
