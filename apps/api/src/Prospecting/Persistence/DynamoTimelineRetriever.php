<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\Port\TimelineRetriever;
use Prospecter\Core\Prospecting\Application\Timeline\Timeline;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactPresence;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangeConformity;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangeReading;
use Prospecter\Core\SharedKernel\Domain\Gesture\Origin;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the timelines in the indexes that `DynamoExchangeRepository` writes (`ExchangeKeys`). It does not restore the
 * exchanges (ADR 0088). A contact's timeline is in the exchanges' `GSI1`. An organization's timeline is in its links'
 * `GSI1`. The exchanges to redact are in `GSI2`, which also counts them (ADR 0074, 0076, 0079). The past is below the
 * reading moment's position, the most recent first. What is to come is above it, the soonest first.
 */
final readonly class DynamoTimelineRetriever implements TimelineRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function ofContact(ContactId $contact, Prospector $reader, \DateTimeImmutable $asOf, ?string $after, int $max): Timeline
    {
        $holder = $this->contactToAttachHolderOf($contact, $reader->accountId);
        $items = $this->prospectingTable->query(ExchangeKeys::timeline($reader->accountId->value, $contact->value), Table::BY_GSI1, $after ?? ExchangeKeys::positionAfter($asOf), $max + 1);

        return $this->timelineOf($items, $max, 0, self::inTheTimelineOfTheContact($reader), $holder);
    }

    public function ofOrganization(OrganizationId $organization, Prospector $reader, \DateTimeImmutable $asOf, ?string $after, int $max): Timeline
    {
        $contacts = $this->contactsOf($organization);
        $links = $this->prospectingTable->query(ExchangeKeys::organizationTimeline($organization->value), Table::BY_GSI1, $after ?? ExchangeKeys::positionAfter($asOf), $max + 1);

        return $this->timelineOf($this->itemsListedBy($links), $max, $this->countToRedact($organization), self::inTheTimelineOf($contacts, $reader));
    }

    public function upcomingWithContact(ContactId $contact, Prospector $reader, \DateTimeImmutable $asOf, ?string $after, int $max): Timeline
    {
        $holder = $this->contactToAttachHolderOf($contact, $reader->accountId);
        $items = $this->prospectingTable->queryAfter(ExchangeKeys::timeline($reader->accountId->value, $contact->value), Table::BY_GSI1, $after ?? ExchangeKeys::positionAfter($asOf), $max + 1);

        return $this->timelineOf($items, $max, 0, self::inTheTimelineOfTheContact($reader), $holder);
    }

    /**
     * Reads the person's contact to attach in the account, then the links `CONTACT#<person>` that the account's
     * organizations write. A person who is neither is no contact of the account.
     *
     * @return string|null the holder of the contact to attach, none for a contact an organization names
     *
     * @throws UnknownContact
     */
    private function contactToAttachHolderOf(ContactId $contact, AccountId $account): ?string
    {
        $toAttach = $this->prospectingTable->item(DynamoContactToAttachRepository::key($contact->value), DynamoContactToAttachRepository::CONTACT_TO_ATTACH);
        $toAttach = null === $toAttach ? null : Typed::document($toAttach['contactToAttach']);

        if (null !== $toAttach && $account->value === $toAttach['accountId']) {
            return Typed::string($toAttach['holder']);
        }

        return $this->isNamedInTheAccount($contact, $account) ? null : throw UnknownContact::identifiedBy($contact);
    }

    private function isNamedInTheAccount(ContactId $contact, AccountId $account): bool
    {
        return array_any($this->prospectingTable->query(OrganizationKeys::contact($contact->value)), static fn (array $link): bool => $account->value === $link['accountId']);
    }

    public function upcomingInOrganization(OrganizationId $organization, Prospector $reader, \DateTimeImmutable $asOf, ?string $after, int $max): Timeline
    {
        $contacts = $this->contactsOf($organization);
        $links = $this->prospectingTable->queryAfter(ExchangeKeys::organizationTimeline($organization->value), Table::BY_GSI1, $after ?? ExchangeKeys::positionAfter($asOf), $max + 1);

        return $this->timelineOf($this->itemsListedBy($links), $max, $this->countToRedact($organization), self::inTheTimelineOf($contacts, $reader));
    }

    public function toRedactIn(OrganizationId $organization, Prospector $reader, ?string $after, int $max): Timeline
    {
        $contacts = $this->contactsOf($organization);
        $links = $this->prospectingTable->query(ExchangeKeys::toRedact($organization->value), Table::BY_GSI2, $after, $max + 1);

        return $this->timelineOf($this->itemsListedBy($links), $max, $this->countToRedact($organization), self::inTheTimelineOf($contacts, $reader));
    }

    /**
     * Reads the organization's contacts in its item `ORGANIZATION#<id>` / `ORGANIZATION`, without restoring it.
     *
     * @return list<string> the persons the organization names as its contacts
     *
     * @throws UnknownOrganization
     */
    private function contactsOf(OrganizationId $organization): array
    {
        $item = $this->prospectingTable->item(OrganizationKeys::organization($organization->value), OrganizationKeys::ORGANIZATION) ?? throw UnknownOrganization::identifiedBy($organization);

        return Typed::strings(Typed::document($item['organization'])['contacts']);
    }

    private function countToRedact(OrganizationId $organization): int
    {
        return $this->prospectingTable->count(ExchangeKeys::toRedact($organization->value), Table::BY_GSI2);
    }

    /**
     * Reads the items of the exchanges that the links name, in the links' order.
     *
     * @param list<array<string, mixed>> $links
     *
     * @return list<array<string, mixed>>
     */
    private function itemsListedBy(array $links): array
    {
        return $this->prospectingTable->itemsInTheOrderOf(Typed::strings(array_column($links, 'SK')), ExchangeKeys::EXCHANGE);
    }

    /**
     * @param list<array<string, mixed>>                         $items a slice and one more item, which tells whether another slice follows
     * @param \Closure(array<string, mixed>): ExchangeInTimeline $read
     */
    private function timelineOf(array $items, int $max, int $toRedact, \Closure $read, ?string $contactToAttachHolderId = null): Timeline
    {
        $slice = Documents::slice(Typed::documents(array_column($items, 'exchange')), $max, ExchangeKeys::positionOf(...));

        return new Timeline(
            array_map($read, $slice->content),
            $slice->next,
            $toRedact,
            $contactToAttachHolderId,
        );
    }

    /**
     * @return \Closure(array<string, mixed>): ExchangeInTimeline
     */
    private static function inTheTimelineOfTheContact(Prospector $reader): \Closure
    {
        return static function (array $exchange) use ($reader): ExchangeInTimeline {
            $document = Typed::document($exchange);

            return self::inTimeline($document, ContactPresence::ofTheContact(null !== $document['contact'], self::contactForgotten($document)), $reader);
        };
    }

    /**
     * @param list<string> $contacts the persons the organization names as its contacts
     *
     * @return \Closure(array<string, mixed>): ExchangeInTimeline
     */
    private static function inTheTimelineOf(array $contacts, Prospector $reader): \Closure
    {
        return static function (array $exchange) use ($contacts, $reader): ExchangeInTimeline {
            $document = Typed::document($exchange);
            $contact = Typed::stringOrNull($document['contact']);
            $presence = ContactPresence::inTheOrganization(null !== $contact, self::contactForgotten($document), in_array($contact, $contacts, true));

            return self::inTimeline($document, $presence, $reader);
        };
    }

    /**
     * @param array<string, mixed> $document
     */
    public static function inTimeline(array $document, ?ContactPresence $presence, Prospector $reader): ExchangeInTimeline
    {
        $facts = Typed::document($document['facts']);
        $text = Typed::stringOrNull($facts['text']);
        $contact = Typed::stringOrNull($document['contact']);
        $keptFor = Typed::strings($document['keptFor']);
        $contactForgotten = self::contactForgotten($document);
        $declaredConform = null !== ($document['redacted'] ?? null);
        $attachments = Typed::array($document['attachments'] ?? []);
        $importedFrom = $document['importedFrom'] ?? null;

        return new ExchangeInTimeline(
            id: Typed::string($document['id']),
            personId: $contact,
            contactPresence: $presence?->value,
            channel: Typed::string($facts['channel']),
            direction: Typed::string($facts['direction']),
            occurredAt: Documents::momentOf(Typed::string($facts['occurredAt'])),
            status: ExchangeDocument::statusOf($document)->value,
            canceller: ExchangeDocument::cancellerOf($document),
            durationInMinutes: ExchangeDocument::durationInMinutesOf($facts),
            text: $text,
            place: Typed::stringOrNull($facts['place'] ?? null),
            link: Typed::stringOrNull($facts['link'] ?? null),
            textFlagged: ExchangeReading::isTextFlagged(null !== $text, $reader),
            textToRedact: ExchangeConformity::isTextToRedact(null !== $text, $contactForgotten, $declaredConform),
            toRedact: ExchangeConformity::isToRedact($contactForgotten, $declaredConform, [] !== $attachments),
            organizationIds: $keptFor,
            attachmentCount: count($attachments),
            campaignId: Typed::stringOrNull($document['campaignId'] ?? null),
            withAContactToAttach: Exchange::isWithAContactToAttach(null !== $contact, [] !== $keptFor),
            holderId: Typed::string($document['createdBy']),
            bookedByLink: Typed::bool($document['bookedByLink'] ?? false),
            importedFrom: null === $importedFrom ? null : Typed::string(Typed::document($importedFrom)['provider']),
            createdByAnAI: Origin::Ai === Documents::originOf($document),
        );
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function contactForgotten(array $document): bool
    {
        return Typed::bool($document['contactForgotten'] ?? false);
    }
}
