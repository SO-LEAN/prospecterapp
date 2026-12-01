<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\EraseExchangesOfContactLeftUnattached;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Erases an exchange of a contact left unattached. It was kept for no organization, so nothing needs it and nothing is
 * left to redact. It goes with the contact (ADR 0146). The policy of its erasure removes its files. The policy sends one
 * command per exchange with the contact (ADR 0243). An exchange kept for an organization stays, and so does an exchange
 * erased since.
 */
final readonly class EraseExchangesOfContactLeftUnattachedHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private ExchangeRepository $exchanges, private Events $events)
    {
    }

    public function __invoke(EraseExchangesOfContactLeftUnattached $command): void
    {
        try {
            $exchange = $this->exchanges->get(new ExchangeId($command->exchangeId));
        } catch (UnknownExchange) {
            return;
        }

        if ($exchange->isKeptForAnOrganization()) {
            return;
        }

        $exchange->erase(by: new MemberId($command->holderId), at: $command->executedAt);
        $this->exchanges->remove($exchange);
        $this->publishWhatHappenedTo($exchange);
    }
}
