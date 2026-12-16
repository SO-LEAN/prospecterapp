<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact;

use Prospecter\Core\Prospecting\Application\LatestExchanges;
use Prospecter\Core\Prospecting\Application\Port\ContactFollowUpSourceRetriever;
use Prospecter\Core\Prospecting\Contract\Event\ContactStatusChanged;
use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Recomputes a contact's follow-up from the exchanges with them, whatever changed and in whatever order the changes
 * come. A change to an exchange asks for it, and so does a rebuild. When the contact's prospecting status changes, the
 * other contexts are told.
 */
final readonly class ContactFollowUpTracker
{
    public function __construct(
        private ContactFollowUpSourceRetriever $sources,
        private LatestExchanges $latestExchanges,
        private ContactFollowUpRepository $followUps,
        private Events $events,
    ) {
    }

    public function track(AccountId $accountId, ContactId $contact, \DateTimeImmutable $asOf, ?ExchangeId $trigger = null): void
    {
        $kept = $this->followUps->ofContacts($accountId, [$contact])[0] ?? null;
        $followUp = ContactFollowUp::of($accountId, $contact, $this->latestExchanges->tracked($accountId, $this->sources->exchangesWith($accountId, $contact), $trigger));
        $this->followUps->save($followUp);

        if ($followUp->changesTheStatusOf($kept)) {
            $this->events->publish(new ContactStatusChanged($accountId->value, $contact->value, $followUp->prospectingStatus()->value, $asOf));
        }
    }
}
