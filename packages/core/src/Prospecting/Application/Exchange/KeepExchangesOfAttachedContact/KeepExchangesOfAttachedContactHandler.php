<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\KeepExchangesOfAttachedContact;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The holder kept an exchange while the contact waited to be attached. This exchange follows the contact into the
 * organization they join (ADR 0146). An exchange already kept for organizations stays as it is (ADR 0074), and so does
 * an exchange erased since. The policy sends one command per exchange with the contact (ADR 0243).
 */
final readonly class KeepExchangesOfAttachedContactHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private ExchangeRepository $exchanges, private Events $events)
    {
    }

    public function __invoke(KeepExchangesOfAttachedContact $command): void
    {
        try {
            $exchange = $this->exchanges->get(new ExchangeId($command->exchangeId));
        } catch (UnknownExchange) {
            return;
        }

        if (null !== $exchange->contactToAttach()) {
            $exchange->keepFor(new OrganizationId($command->organizationId), by: new MemberId($command->memberId), at: $command->executedAt);
            $this->exchanges->save($exchange);
            $this->publishWhatHappenedTo($exchange);
        }
    }
}
