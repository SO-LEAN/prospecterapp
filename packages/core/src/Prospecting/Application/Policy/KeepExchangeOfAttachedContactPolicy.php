<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Exchange\KeepExchangeOfAttachedContact\KeepExchangeOfAttachedContact;
use Prospecter\Core\Prospecting\Application\Port\ExchangeIdsRetriever;
use Prospecter\Core\Prospecting\Domain\Event\ContactAdded;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When a member adds a contact to an organization, the exchanges held while the contact was to attach follow them
 * into it (ADR 0146), one command per exchange with the contact (ADR 0243).
 */
final readonly class KeepExchangeOfAttachedContactPolicy implements Policy
{
    public function __construct(private ExchangeIdsRetriever $exchanges)
    {
    }

    /**
     * @return array<string, KeepExchangeOfAttachedContact> by exchange
     */
    public function __invoke(ContactAdded $event): array
    {
        $commands = [];

        foreach ($this->exchanges->withContact($event->contact, $event->accountId) as $exchange) {
            $commands[$exchange] = new KeepExchangeOfAttachedContact(
                accountId: $event->accountId->value,
                memberId: $event->by->value,
                organizationId: $event->organization->value,
                exchangeId: $exchange,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }
}
