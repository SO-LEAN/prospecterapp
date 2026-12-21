<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\MeetingPlace;
use Prospecter\Core\Prospecting\Application\Port\MeetingPlaceRetriever;
use Prospecter\Core\Prospecting\Domain\Exception\ContactToAttachOfAnother;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class DynamoMeetingPlaceRetriever implements MeetingPlaceRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function proposedFor(ContactId $contact, Prospector $reader): ?MeetingPlace
    {
        $organizationIds = $this->organizationsNaming($contact, $reader);

        if ([] === $organizationIds) {
            $this->ensureHeldBy($contact, $reader);

            return null;
        }

        foreach ($organizationIds as $organizationId) {
            $place = $this->placeOf($organizationId);

            if (null !== $place) {
                return $place;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function organizationsNaming(ContactId $contact, Prospector $reader): array
    {
        $links = array_filter($this->prospectingTable->query(OrganizationKeys::contact($contact->value)), static fn (array $link): bool => $reader->accountId->value === $link['accountId']);

        return array_values(array_map(static fn (array $link): string => Typed::string($link['organizationId']), $links));
    }

    /**
     * @throws UnknownContact|ContactToAttachOfAnother
     */
    private function ensureHeldBy(ContactId $contact, Prospector $reader): void
    {
        $item = $this->prospectingTable->item(DynamoContactToAttachRepository::key($contact->value), DynamoContactToAttachRepository::CONTACT_TO_ATTACH);
        $toAttach = null === $item ? null : Typed::document($item['contactToAttach']);

        if (null === $toAttach || $reader->accountId->value !== $toAttach['accountId']) {
            throw UnknownContact::identifiedBy($contact);
        }

        if ($reader->id->value !== $toAttach['holder']) {
            throw ContactToAttachOfAnother::untilAttached();
        }
    }

    private function placeOf(string $organizationId): ?MeetingPlace
    {
        $item = $this->prospectingTable->item(OrganizationKeys::organization($organizationId), OrganizationKeys::ORGANIZATION);
        $address = null === $item ? null : Documents::addressOf(Typed::document($item['organization'])['address'] ?? null);

        return true === $address?->pointsToAPlace() ? new MeetingPlace($organizationId, $address->street, $address->postalCode, $address->city, $address->country) : null;
    }
}
