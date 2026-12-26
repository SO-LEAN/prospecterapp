<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Hydrator;
use App\Shared\Persistence\Revision;
use App\Shared\Persistence\Table;
use App\Shared\Persistence\Write;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Domain\Exception\ExchangeNotedMeanwhile;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Erasure;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFingerprint;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Fingerprinted;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class DynamoExchangeRepository implements ExchangeRepository
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function get(ExchangeId $id): Exchange
    {
        $item = $this->prospectingTable->item(ExchangeKeys::exchange($id->value), ExchangeKeys::EXCHANGE) ?? throw UnknownExchange::identifiedBy($id);

        return ExchangeDocument::exchange($item['exchange']);
    }

    public function save(Exchange $exchange): void
    {
        $document = ExchangeDocument::of($exchange);
        $stored = $this->prospectingTable->item(ExchangeKeys::exchange($exchange->id()->value), ExchangeKeys::EXCHANGE);

        $this->prospectingTable->transact([
            $this->prospectingTable->revising($this->itemOf($document, Revision::after($stored))),
            ...$this->linksToItsOrganizations($document, $exchange->isToRedact(), self::storedKeptFor($stored)),
            ...$this->linkInTheAgendaOfItsHolder($document, self::storedDocument($stored)),
            $this->prospectingTable->putting(self::linkInTheCalendarOfItsHolder($document)),
            ...$this->registrationOfItsFingerprint($exchange, $stored),
        ]);
    }

    /**
     * The condition is NotedOnce's safety net (ADR 0166).
     *
     * @param array<string, mixed>|null $stored
     *
     * @return list<Write>
     */
    private function registrationOfItsFingerprint(Exchange $exchange, ?array $stored): array
    {
        $registration = self::registrationOf($exchange);
        if (null === $registration || null !== $stored) {
            return [];
        }

        return [$this->prospectingTable->putting($registration, 'attribute_not_exists(PK)', refusal: ExchangeNotedMeanwhile::byAnother(...))];
    }

    /**
     * `GSI1` lists the registration among its contact's fingerprints, so that it is forgotten with them.
     *
     * @return array{PK: string, SK: string, ...<string, mixed>}|null
     */
    private static function registrationOf(Exchange $exchange): ?array
    {
        $fingerprint = $exchange->fingerprint();
        if (null === $fingerprint) {
            return null;
        }
        $registration = ['PK' => ExchangeKeys::fingerprint($exchange->accountId()->value, $fingerprint->value), 'SK' => ExchangeKeys::FINGERPRINT, 'exchangeId' => $exchange->id()->value];
        $contact = Typed::objectOrNull(Hydrator::stateOf($exchange)['contact'], ContactId::class);

        return null === $contact ? $registration : $registration + ['GSI1PK' => ExchangeKeys::fingerprintsOf($exchange->accountId()->value, $contact->value), 'GSI1SK' => $fingerprint->value];
    }

    public function remove(Exchange $exchange): void
    {
        $document = ExchangeDocument::of($exchange);
        $stored = $this->prospectingTable->item(ExchangeKeys::exchange($exchange->id()->value), ExchangeKeys::EXCHANGE);

        $this->prospectingTable->transact([
            $this->prospectingTable->deletingRevised(ExchangeKeys::exchange($exchange->id()->value), ExchangeKeys::EXCHANGE),
            ...$this->linksToItsOrganizations(['keptFor' => []] + $document, false, self::storedKeptFor($stored)),
            ...$this->linkInTheAgendaOfItsHolder(['status' => ExchangeStatus::Done->value] + $document, self::storedDocument($stored)),
            $this->prospectingTable->deleting(ExchangeKeys::calendar(Typed::string($document['createdBy'])), ExchangeKeys::exchange($exchange->id()->value)),
            ...$this->erasureOfItsFingerprint($exchange),
        ]);
    }

    /**
     * @param array<string, mixed>|null $stored the exchange's item as stored, null for a new exchange
     *
     * @return array<string, mixed>|null
     */
    private static function storedDocument(?array $stored): ?array
    {
        return null === $stored ? null : Typed::document($stored['exchange']);
    }

    /**
     * @param array<string, mixed>|null $stored the exchange's item as stored, null for a new exchange
     *
     * @return list<string>
     */
    private static function storedKeptFor(?array $stored): array
    {
        return Typed::strings(self::storedDocument($stored)['keptFor'] ?? []);
    }

    /**
     * The registration is written whole, in case the exchange was logged before it registered its fingerprint
     * (ADR 0166).
     *
     * @return list<Write>
     */
    private function erasureOfItsFingerprint(Exchange $exchange): array
    {
        $registration = self::registrationOf($exchange);
        $erasure = Hydrator::stateOf($exchange)['erasure'];
        if (null === $registration || !$erasure instanceof Erasure) {
            return [];
        }

        return [$this->prospectingTable->putting(
            $registration + ['erasedBy' => $erasure->by->value, 'erasedAt' => Documents::moment($erasure->at)],
            'attribute_not_exists(PK) OR exchangeId = :exchange',
            [':exchange' => $exchange->id()->value],
        )];
    }

    public function fingerprinted(AccountId $accountId, ExchangeFingerprint $fingerprint): ?Fingerprinted
    {
        $item = $this->prospectingTable->item(ExchangeKeys::fingerprint($accountId->value, $fingerprint->value), ExchangeKeys::FINGERPRINT);

        if (null === $item) {
            return null;
        }
        $erasure = isset($item['erasedBy']) ? new Erasure(new MemberId(Typed::string($item['erasedBy'])), Documents::momentOf(Typed::string($item['erasedAt']))) : null;

        return new Fingerprinted(new ExchangeId(Typed::string($item['exchangeId'])), $erasure);
    }

    public function forgetFingerprintsOf(AccountId $accountId, ContactId $contact): void
    {
        $registrations = $this->prospectingTable->query(ExchangeKeys::fingerprintsOf($accountId->value, $contact->value), Table::BY_GSI1);
        $this->prospectingTable->transact(array_map(fn (array $registration): Write => $this->prospectingTable->deleting(Typed::string($registration['PK']), Typed::string($registration['SK'])), $registrations));
    }

    public function ofCampaign(AccountId $accountId, CampaignId $campaign): array
    {
        return $this->exchangesOf(array_values(array_filter(
            $this->prospectingTable->query(ExchangeKeys::ofAccount($accountId->value), Table::BY_GSI2),
            static fn (array $item): bool => ExchangeDocument::namesTheCampaign($item, $campaign),
        )));
    }

    /**
     * A stored exchange's registration holds only its fingerprint, so this writes over no erasure (ADR 0166).
     */
    public function writeTheKeysAgain(): int
    {
        $items = $this->prospectingTable->scan(ExchangeKeys::EXCHANGE.'#');
        $this->prospectingTable->batch([
            ...array_map(fn (array $item): array => $this->itemOf(Typed::document($item['exchange']), Revision::of($item)), $items),
            ...array_map(static fn (array $item): array => self::linkInTheCalendarOfItsHolder(Typed::document($item['exchange'])), $items),
            ...array_values(array_filter(array_map(static fn (array $item): ?array => self::registrationOf(ExchangeDocument::exchange($item['exchange'])), $items))),
        ]);

        return count($items);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array{PK: string, SK: string, ...<string, mixed>}
     */
    private function itemOf(array $document, int $revision): array
    {
        $id = Typed::string($document['id']);
        $accountId = Typed::string($document['accountId']);
        $contact = Typed::stringOrNull($document['contact']);
        $inTheTimelineOfItsContact = null === $contact ? [] : [
            'GSI1PK' => ExchangeKeys::timeline($accountId, $contact),
            'GSI1SK' => ExchangeKeys::positionOf($document),
        ];

        return [
            'PK' => ExchangeKeys::exchange($id),
            'SK' => ExchangeKeys::EXCHANGE,
            ...$inTheTimelineOfItsContact,
            'GSI2PK' => ExchangeKeys::ofAccount($accountId),
            'GSI2SK' => $id,
            Revision::ATTRIBUTE => $revision,
            'exchange' => $document,
        ];
    }

    /**
     * Each link places the exchange at its moment in its organization's timeline, because a correction may move it.
     *
     * @param array<string, mixed> $document
     * @param list<string>         $storedKeptFor
     *
     * @return list<Write>
     */
    private function linksToItsOrganizations(array $document, bool $toRedact, array $storedKeptFor): array
    {
        $exchange = ExchangeKeys::exchange(Typed::string($document['id']));
        $position = ExchangeKeys::positionOf($document);
        $keptFor = Typed::strings($document['keptFor']);
        $link = static fn (string $organization): array => [
            'PK' => ExchangeKeys::keptFor($organization),
            'SK' => $exchange,
            'GSI1PK' => ExchangeKeys::organizationTimeline($organization),
            'GSI1SK' => $position,
            ...($toRedact ? ['GSI2PK' => ExchangeKeys::toRedact($organization), 'GSI2SK' => $position] : []),
        ];

        return [
            ...array_map(fn (string $organization): Write => $this->prospectingTable->putting($link($organization)), $keptFor),
            ...array_map(fn (string $organization): Write => $this->prospectingTable->deleting(ExchangeKeys::keptFor($organization), $exchange), array_values(array_diff($storedKeptFor, $keptFor))),
        ];
    }

    /**
     * @param array<string, mixed>      $document
     * @param array<string, mixed>|null $stored
     *
     * @return list<Write>
     */
    private function linkInTheAgendaOfItsHolder(array $document, ?array $stored): array
    {
        $agenda = ExchangeKeys::agenda(Typed::string($document['createdBy']));
        $exchange = ExchangeKeys::exchange(Typed::string($document['id']));

        return match (true) {
            ExchangeStatus::Planned === ExchangeDocument::statusOf($document) => [$this->prospectingTable->putting(['PK' => $agenda, 'SK' => $exchange, 'GSI1PK' => $agenda, 'GSI1SK' => ExchangeKeys::positionOf($document)])],
            null !== $stored && ExchangeStatus::Planned === ExchangeDocument::statusOf($stored) => [$this->prospectingTable->deleting($agenda, $exchange)],
            default => [],
        };
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array{PK: string, SK: string, GSI1PK: string, GSI1SK: string}
     */
    private static function linkInTheCalendarOfItsHolder(array $document): array
    {
        $calendar = ExchangeKeys::calendar(Typed::string($document['createdBy']));

        return ['PK' => $calendar, 'SK' => ExchangeKeys::exchange(Typed::string($document['id'])), 'GSI1PK' => $calendar, 'GSI1SK' => ExchangeKeys::calendarPositionOf($document)];
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return list<Exchange>
     */
    private function exchangesOf(array $items): array
    {
        return array_map(static fn (array $item): Exchange => ExchangeDocument::exchange($item['exchange']), $items);
    }
}
