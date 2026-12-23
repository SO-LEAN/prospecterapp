<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Contact\TrackContactFollowUp\TrackContactFollowUp;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Event\ContactAdded;
use Prospecter\Core\Prospecting\Domain\Event\ContactsLeftWithoutOrganization;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachAttached;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachForgotten;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachHandedOver;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachMet;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachTransferred;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeCorrected;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeErased;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMarkedDone;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMarkedMissed;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeNoted;
use Prospecter\Core\Prospecting\Domain\Event\ExchangePlanned;
use Prospecter\Core\Prospecting\Domain\Event\InterlocutorsOfOpenOpportunitiesChanged;
use Prospecter\Core\Prospecting\Domain\Event\UnattachedContactErased;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * When an exchange with a contact is noted, planned, marked done or missed, corrected or erased, the contact's
 * follow-up is recomputed. An exchange with an organization itself, or erased since, concerns no contact. The
 * follow-up is recomputed too where the contact stands in the contacts' list changes: when the account starts or stops
 * knowing them, when the member who holds them while they wait to be attached changes, and when an open opportunity
 * starts or stops naming them.
 */
final readonly class TrackContactFollowUpPolicy implements Policy
{
    public function __construct(private HeldExchangeRetriever $exchanges)
    {
    }

    /**
     * @return array<string, TrackContactFollowUp> by contact
     */
    public function __invoke(ExchangeNoted|ExchangePlanned|ExchangeMarkedDone|ExchangeMarkedMissed|ExchangeCorrected|ExchangeErased|ContactAdded|ContactsLeftWithoutOrganization|InterlocutorsOfOpenOpportunitiesChanged|ContactToAttachMet|ContactToAttachAttached|ContactToAttachTransferred|ContactToAttachHandedOver|UnattachedContactErased|ContactToAttachForgotten $event): array
    {
        return match (true) {
            $event instanceof ContactsLeftWithoutOrganization, $event instanceof InterlocutorsOfOpenOpportunitiesChanged => self::standingsOf($event->accountId, $event->contacts, $event->occurredAt),
            $event instanceof ContactAdded, $event instanceof ContactToAttachMet, $event instanceof ContactToAttachAttached, $event instanceof ContactToAttachTransferred, $event instanceof ContactToAttachHandedOver, $event instanceof UnattachedContactErased, $event instanceof ContactToAttachForgotten => self::standingsOf($event->accountId, [$event->contact], $event->occurredAt),
            default => $this->followUpAfter($event),
        };
    }

    /**
     * @return array<string, TrackContactFollowUp> by contact
     */
    private function followUpAfter(ExchangeNoted|ExchangePlanned|ExchangeMarkedDone|ExchangeMarkedMissed|ExchangeCorrected|ExchangeErased $event): array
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
     * @param list<ContactId> $contacts
     *
     * @return array<string, TrackContactFollowUp> by contact
     */
    private static function standingsOf(AccountId $accountId, array $contacts, \DateTimeImmutable $at): array
    {
        $tracked = [];

        foreach ($contacts as $contact) {
            $tracked[$contact->value] = new TrackContactFollowUp(accountId: $accountId->value, contactId: $contact->value, exchangeId: null, executedAt: $at);
        }

        return $tracked;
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
