<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\StopKeepingExchanges;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An organization that is no longer prospected takes its exchanges along. The policy sends one command per exchange it
 * keeps (ADR 0243). An exchange still kept for another organization is saved. Another one is erased by its own command
 * (EraseExchangeLeftWithoutOrganization, ADR 0074). An exchange erased since is left alone.
 */
final readonly class StopKeepingExchangesHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private ExchangeRepository $exchanges,
        private Events $events,
    ) {
    }

    public function __invoke(StopKeepingExchanges $command): void
    {
        try {
            $exchange = $this->exchanges->get(new ExchangeId($command->exchangeId));
        } catch (UnknownExchange) {
            return;
        }

        $exchange->stopKeepingFor(new OrganizationId($command->organizationId), by: new MemberId($command->memberId), at: $command->executedAt);

        if ($exchange->isKeptForAnOrganization()) {
            $this->exchanges->save($exchange);
        }

        $this->publishWhatHappenedTo($exchange);
    }
}
