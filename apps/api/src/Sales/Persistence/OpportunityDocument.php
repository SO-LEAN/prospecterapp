<?php

declare(strict_types=1);

namespace App\Sales\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Hydrator;
use App\Shared\Typed;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\StageInSheet;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\OpportunityFactsResponse;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\Engagement;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\LossReason;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OpportunityIntent;
use Prospecter\Core\Sales\Domain\Model\OpportunityName;
use Prospecter\Core\Sales\Domain\Model\OpportunityStage;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Model\Outcome;
use Prospecter\Core\Sales\Domain\Model\StageEntry;
use Prospecter\Core\Sales\Domain\Rule\OpportunityPossibilities;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An opportunity as its item keeps it, and the read model read from it without restoring the opportunity (ADR 0088).
 */
final class OpportunityDocument
{
    /** A start date is a calendar day, without a time or a time zone. */
    private const string DAY = 'Y-m-d';
    /** The day's midnight, in the zone its input gave it */
    private const string MIDNIGHT_OF_DAY = '!Y-m-d';
    private const string WON = 'won';
    private const string LOST = 'lost';

    /**
     * @return array<string, mixed>
     */
    public static function of(Opportunity $opportunity): array
    {
        $state = Hydrator::stateOf($opportunity);
        $deal = Typed::object($state['deal'], Deal::class);
        $outcome = Typed::objectOrNull($state['outcome'], Outcome::class);

        return [
            'id' => Typed::object($state['id'], OpportunityId::class)->value,
            'accountId' => Typed::object($state['accountId'], AccountId::class)->value,
            'author' => Typed::object($state['author'], MemberId::class)->value,
            'name' => $deal->name->value,
            'organization' => $deal->organization->value,
            'endClient' => $deal->endClient?->value,
            'interlocutor' => $deal->interlocutor?->value,
            'openedFrom' => $deal->openedFrom?->value,
            'dailyRate' => $deal->engagement->dailyRate,
            'startsOn' => $deal->engagement->startsOn?->format(self::DAY),
            'days' => $deal->engagement->days,
            'stage' => Typed::object($state['stage'], OpportunityStage::class)->value,
            'stages' => array_map(static fn (StageEntry $entry): array => ['stage' => $entry->stage->value, 'enteredAt' => Documents::moment($entry->enteredAt)], Typed::objects($state['stages'], StageEntry::class)),
            'outcome' => null === $outcome ? null : [
                'won' => $outcome->isWon(),
                'lossReason' => $outcome->lossReason?->value,
                'comment' => $outcome->comment,
                'closedAt' => Documents::moment($outcome->closedAt),
            ],
            'exchanges' => array_map(static fn (ExchangeId $exchange): string => $exchange->value, Typed::objects($state['exchanges'], ExchangeId::class)),
            'notes' => Typed::stringOrNull($state['notes']),
            'createdAt' => Documents::moment(Typed::object($state['createdAt'], \DateTimeImmutable::class)),
            'modifiedAt' => Documents::moment(Typed::object($state['modifiedAt'], \DateTimeImmutable::class)),
            'lastActivityAt' => Documents::moment(Typed::object($state['lastActivityAt'], \DateTimeImmutable::class)),
        ];
    }

    /**
     * Restores the opportunity from its item's untyped document.
     */
    public static function opportunity(mixed $document): Opportunity
    {
        $document = Typed::document($document);

        return Hydrator::restore(Opportunity::class, [
            'id' => new OpportunityId(Typed::string($document['id'])),
            'accountId' => new AccountId(Typed::string($document['accountId'])),
            'author' => new MemberId(Typed::string($document['author'])),
            'deal' => self::dealOf($document),
            'stage' => OpportunityStage::from(Typed::string($document['stage'])),
            'stages' => self::stagesOf($document),
            'createdAt' => Documents::momentOf(Typed::string($document['createdAt'])),
            'modifiedAt' => Documents::momentOf(Typed::string($document['modifiedAt'])),
            'outcome' => self::outcomeOf($document),
            'exchanges' => array_map(static fn (string $exchange): ExchangeId => new ExchangeId($exchange), self::exchangesOf($document)),
            'notes' => self::notesOf($document),
            'lastActivityAt' => self::lastActivityOf($document),
        ]);
    }

    /**
     * The read model from its item's untyped document.
     */
    public static function sheet(mixed $document): OpportunitySheet
    {
        $document = Typed::document($document);
        $deal = self::dealOf($document);
        $outcome = self::outcomeOf($document);

        return new OpportunitySheet(
            id: Typed::string($document['id']),
            accountId: Typed::string($document['accountId']),
            name: $deal->name->value,
            organizationId: $deal->organization->value,
            endClientId: $deal->endClient?->value,
            interlocutorId: $deal->interlocutor?->value,
            openedFromExchangeId: $deal->openedFrom?->value,
            stage: Typed::string($document['stage']),
            dailyRate: $deal->engagement->dailyRate,
            startsOn: $deal->engagement->startsOn,
            days: $deal->engagement->days,
            estimatedAmount: $deal->engagement->estimatedAmount(),
            notes: self::notesOf($document),
            stages: array_map(static fn (StageEntry $entry): StageInSheet => new StageInSheet($entry->stage->value, $entry->enteredAt), self::stagesOf($document)),
            outcome: null === $outcome ? null : ($outcome->isWon() ? self::WON : self::LOST),
            lossReason: $outcome?->lossReason?->value,
            lossComment: $outcome?->comment,
            closedAt: $outcome?->closedAt,
            possibleIntents: array_map(static fn (OpportunityIntent $intent): string => $intent->name, OpportunityPossibilities::given(closed: null !== $outcome)),
            authorId: Typed::string($document['author']),
            createdAt: Documents::momentOf(Typed::string($document['createdAt'])),
            modifiedAt: Documents::momentOf(Typed::string($document['modifiedAt'])),
            lastActivityAt: self::lastActivityOf($document),
            exchangeIds: self::exchangesOf($document),
        );
    }

    /**
     * The facts that the other contexts count, from its item's untyped document and the item's revision.
     */
    public static function facts(mixed $document, int $revision): OpportunityFactsResponse
    {
        $document = Typed::document($document);
        $stages = self::stagesOf($document);
        $outcome = self::outcomeOf($document);

        return new OpportunityFactsResponse(
            Typed::string($document['id']),
            Typed::string($document['organization']),
            $revision,
            true,
            array_map(static fn (StageEntry $entry): string => $entry->stage->value, $stages),
            array_map(static fn (StageEntry $entry): \DateTimeImmutable => $entry->enteredAt, $stages),
            null === $outcome ? null : ($outcome->isWon() ? self::WON : self::LOST),
            $outcome?->lossReason?->value,
            $outcome?->closedAt,
            Typed::stringOrNull($document['interlocutor']),
        );
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function dealOf(array $document): Deal
    {
        $interlocutor = Typed::stringOrNull($document['interlocutor']);
        $openedFrom = Typed::stringOrNull($document['openedFrom']);
        $startsOn = Typed::stringOrNull($document['startsOn']);

        return new Deal(
            OpportunityName::of(Typed::string($document['name'])),
            new OrganizationId(Typed::string($document['organization'])),
            null === $document['endClient'] ? null : new OrganizationId(Typed::string($document['endClient'])),
            null === $interlocutor ? null : new ContactId($interlocutor),
            Engagement::of(
                Typed::intOrNull($document['dailyRate']),
                null === $startsOn ? null : (\DateTimeImmutable::createFromFormat(self::MIDNIGHT_OF_DAY, $startsOn) ?: throw new \UnexpectedValueException(sprintf('"%s" is no stored day', $startsOn))),
                Typed::intOrNull($document['days']),
            ),
            null === $openedFrom ? null : new ExchangeId($openedFrom),
        );
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return list<StageEntry>
     */
    private static function stagesOf(array $document): array
    {
        return array_map(
            static fn (array $entry): StageEntry => new StageEntry(OpportunityStage::from(Typed::string($entry['stage'])), Documents::momentOf(Typed::string($entry['enteredAt']))),
            Typed::documents($document['stages']),
        );
    }

    /**
     * An opportunity saved before it linked exchanges keeps none.
     *
     * @param array<string, mixed> $document
     *
     * @return list<string>
     */
    private static function exchangesOf(array $document): array
    {
        return Typed::strings($document['exchanges'] ?? []);
    }

    /**
     * An opportunity saved before it had notes has none.
     *
     * @param array<string, mixed> $document
     */
    private static function notesOf(array $document): ?string
    {
        return Typed::stringOrNull($document['notes'] ?? null);
    }

    /**
     * An opportunity saved before it kept its last activity takes its last change for it.
     *
     * @param array<string, mixed> $document
     */
    private static function lastActivityOf(array $document): \DateTimeImmutable
    {
        return Documents::momentOf(Typed::string($document['lastActivityAt'] ?? $document['modifiedAt']));
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function outcomeOf(array $document): ?Outcome
    {
        if (null === $document['outcome']) {
            return null;
        }

        $outcome = Typed::document($document['outcome']);
        $closedAt = Documents::momentOf(Typed::string($outcome['closedAt']));

        return Typed::bool($outcome['won'])
            ? Outcome::won($closedAt)
            : Outcome::lost(LossReason::from(Typed::string($outcome['lossReason'])), Typed::stringOrNull($outcome['comment']), $closedAt);
    }
}
