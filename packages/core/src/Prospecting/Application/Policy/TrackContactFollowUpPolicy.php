<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Contact\TrackContactFollowUp\TrackContactFollowUp;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeCorrected;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeErased;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMarkedDone;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMarkedMissed;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeNoted;
use Prospecter\Core\Prospecting\Domain\Event\ExchangePlanned;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When an exchange with a contact is noted, planned, marked done or missed, corrected or erased, the contact's
 * follow-up is recomputed. An exchange with an organization itself, or erased since, concerns no contact.
 */
final readonly class TrackContactFollowUpPolicy implements Policy
{
    public function __construct(private HeldExchangeRetriever $exchanges)
    {
    }

    /**
     * @return array<string, TrackContactFollowUp> by contact
     */
    public function __invoke(ExchangeNoted|ExchangePlanned|ExchangeMarkedDone|ExchangeMarkedMissed|ExchangeCorrected|ExchangeErased $event): array
    {
        $contact = $this->contactOf($event);

        return null === $contact ? [] : [$contact => new TrackContactFollowUp(
            accountId: $event->accountId->value,
            contactId: $contact,
            exchangeId: $event->exchange->value,
            executedAt: $event->occurredAt,
        )];
    }

    /**
     * An erased exchange is read no more, so its event names its contact.
     */
    private function contactOf(ExchangeNoted|ExchangePlanned|ExchangeMarkedDone|ExchangeMarkedMissed|ExchangeCorrected|ExchangeErased $event): ?string
    {
        if ($event instanceof ExchangeErased) {
            return $event->contact?->value;
        }

        return $this->exchanges->ofIds($event->accountId, [$event->exchange])[0]->contactId ?? null;
    }
}
