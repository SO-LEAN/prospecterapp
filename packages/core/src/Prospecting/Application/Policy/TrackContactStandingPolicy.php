<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Contact\TrackContactFollowUp\TrackContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Event\ContactAdded;
use Prospecter\Core\Prospecting\Domain\Event\ContactsLeftWithoutOrganization;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachAttached;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachHandedOver;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachMet;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachTransferred;
use Prospecter\Core\Prospecting\Domain\Event\InterlocutorsOfOpenOpportunitiesChanged;
use Prospecter\Core\Prospecting\Domain\Event\UnattachedContactErased;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * Policy: when the account starts or stops knowing a contact, when the member who holds a contact to attach changes,
 * or when an open opportunity starts or stops naming a contact, the contact's follow-up is tracked again, so that the contacts' list shows where they stand.
 */
final readonly class TrackContactStandingPolicy implements Policy
{
    /**
     * @return array<string, TrackContactFollowUp> by contact
     */
    public function __invoke(ContactAdded|ContactsLeftWithoutOrganization|InterlocutorsOfOpenOpportunitiesChanged|ContactToAttachMet|ContactToAttachAttached|ContactToAttachTransferred|ContactToAttachHandedOver|UnattachedContactErased $event): array
    {
        $contacts = $event instanceof ContactsLeftWithoutOrganization || $event instanceof InterlocutorsOfOpenOpportunitiesChanged ? $event->contacts : [$event->contact];
        $tracked = [];

        foreach ($contacts as $contact) {
            $tracked[$contact->value] = new TrackContactFollowUp(accountId: $event->accountId->value, contactId: $contact->value, exchangeId: null, executedAt: $event->occurredAt);
        }

        return $tracked;
    }
}
