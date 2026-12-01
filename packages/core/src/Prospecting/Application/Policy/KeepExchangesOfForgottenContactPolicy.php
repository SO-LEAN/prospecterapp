<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Prospecting\Application\Exchange\KeepExchangesOfForgottenContact\KeepExchangesOfForgottenContact;
use Prospecter\Core\Prospecting\Application\Port\ExchangeIdsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * When PersonalData forgets a contact, the contact's exchanges are kept, to be redacted (ADR 0079), one command per
 * exchange (ADR 0243).
 */
final readonly class KeepExchangesOfForgottenContactPolicy implements Policy
{
    public function __construct(private ExchangeIdsRetriever $exchanges)
    {
    }

    /**
     * @return array<string, KeepExchangesOfForgottenContact> by exchange
     */
    public function __invoke(ContactForgotten $event): array
    {
        $commands = [];

        foreach ($this->exchanges->withContact(new ContactId($event->personId), new AccountId($event->accountId)) as $exchange) {
            $commands[$exchange] = new KeepExchangesOfForgottenContact(
                accountId: $event->accountId,
                memberId: $event->memberId,
                exchangeId: $exchange,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }
}
