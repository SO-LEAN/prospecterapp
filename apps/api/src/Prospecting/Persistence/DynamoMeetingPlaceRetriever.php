<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\ContactMeetingPlace;
use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\MeetingPlace;
use Prospecter\Core\Prospecting\Application\Port\MeetingPlaceRetriever;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class DynamoMeetingPlaceRetriever implements MeetingPlaceRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function proposedFor(ContactId $contact, AccountId $account): ContactMeetingPlace
    {
        $organizationIds = $this->organizationsNaming($contact, $account);

        if ([] === $organizationIds) {
            return new ContactMeetingPlace(null, $this->holderOf($contact, $account));
        }

        foreach ($organizationIds as $organizationId) {
            $place = $this->placeOf($organizationId);

            if (null !== $place) {
                return new ContactMeetingPlace($place);
            }
        }

        return new ContactMeetingPlace(null);
    }

    /**
     * @return list<string>
     */
    private function organizationsNaming(ContactId $contact, AccountId $account): array
    {
        $links = array_filter($this->prospectingTable->query(OrganizationKeys::contact($contact->value)), static fn (array $link): bool => $account->value === $link['accountId']);

        return array_values(array_map(static fn (array $link): string => Typed::string($link['organizationId']), $links));
    }

    /**
     * @throws UnknownContact
     */
    private function holderOf(ContactId $contact, AccountId $account): string
    {
        $item = $this->prospectingTable->item(DynamoContactToAttachRepository::key($contact->value), DynamoContactToAttachRepository::CONTACT_TO_ATTACH);
        $toAttach = null === $item ? null : Typed::document($item['contactToAttach']);

        if (null === $toAttach || $account->value !== $toAttach['accountId']) {
            throw UnknownContact::identifiedBy($contact);
        }

        return Typed::string($toAttach['holder']);
    }

    private function placeOf(string $organizationId): ?MeetingPlace
    {
        $item = $this->prospectingTable->item(OrganizationKeys::organization($organizationId), OrganizationKeys::ORGANIZATION);
        $address = null === $item ? null : Documents::addressOf(Typed::document($item['organization'])['address'] ?? null);

        return true === $address?->pointsToAPlace() ? new MeetingPlace($organizationId, $address->street, $address->postalCode, $address->city, $address->country) : null;
    }
}
