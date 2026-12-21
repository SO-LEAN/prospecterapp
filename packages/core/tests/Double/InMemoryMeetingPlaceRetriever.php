<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\MeetingPlace;
use Prospecter\Core\Prospecting\Application\Port\MeetingPlaceRetriever;
use Prospecter\Core\Prospecting\Domain\Exception\ContactToAttachOfAnother;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the organizations and the contacts to attach the in-memory repositories saved, as the adapter reads the
 * table's items.
 */
final readonly class InMemoryMeetingPlaceRetriever implements MeetingPlaceRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function proposedFor(ContactId $contact, Prospector $reader): ?MeetingPlace
    {
        $naming = $this->naming($contact, $reader->accountId);

        if ([] === $naming) {
            $this->ensureHeldBy($contact, $reader);

            return null;
        }

        $located = array_find($naming, static fn (Organization $organization): bool => true === self::addressOf($organization)?->pointsToAPlace());

        return null === $located ? null : self::placeOf($located);
    }

    /**
     * @return list<Organization>
     */
    private function naming(ContactId $contact, AccountId $account): array
    {
        return array_values(array_filter($this->database->organizations(), static fn (Organization $organization): bool => StateOf::the($organization)->object('accountId', AccountId::class)->equals($account)
            && array_any(StateOf::the($organization)->listOf('contacts', ContactId::class), $contact->equals(...))));
    }

    /**
     * @throws UnknownContact|ContactToAttachOfAnother
     */
    private function ensureHeldBy(ContactId $contact, Prospector $reader): void
    {
        $toAttach = $this->database->contactToAttach($contact->value);

        if (null === $toAttach || !StateOf::the($toAttach)->object('accountId', AccountId::class)->equals($reader->accountId)) {
            throw UnknownContact::identifiedBy($contact);
        }

        if (!StateOf::the($toAttach)->object('holder', MemberId::class)->equals($reader->id)) {
            throw ContactToAttachOfAnother::untilAttached();
        }
    }

    private static function addressOf(Organization $organization): ?Address
    {
        return StateOf::the($organization)->objectOrNull('address', Address::class);
    }

    private static function placeOf(Organization $organization): MeetingPlace
    {
        $address = self::addressOf($organization);

        return new MeetingPlace($organization->id()->value, $address?->street, $address?->postalCode, $address?->city, $address?->country);
    }
}
