<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Sales\Application\Opportunity\HistoryFilter;
use Prospecter\Core\Sales\Application\Opportunity\OpenOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\OpportunityHistory;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\StageInSheet;
use Prospecter\Core\Sales\Application\Port\OpportunitySheetRetriever;
use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OpportunityIntent;
use Prospecter\Core\Sales\Domain\Model\OpportunityStage;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Model\Outcome;
use Prospecter\Core\Sales\Domain\Model\StageEntry;
use Prospecter\Core\Sales\Domain\Rule\OpportunityPossibilities;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The DynamoDB retriever in the scenarios: the opportunities that the repository saved, read without their getters.
 */
final readonly class InMemoryOpportunitySheetRetriever implements OpportunitySheetRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function get(AccountId $accountId, OpportunityId $id): OpportunitySheet
    {
        $opportunity = $this->database->opportunity($accountId->value, $id->value) ?? throw UnknownOpportunity::identifiedBy($id);

        return self::sheetOf($opportunity);
    }

    public function openOf(AccountId $accountId): OpenOpportunities
    {
        $open = array_filter($this->database->opportunities(), static fn (Opportunity $opportunity): bool => $opportunity->accountId()->equals($accountId) && null === StateOf::the($opportunity)->objectOrNull('outcome', Outcome::class));
        $sheets = array_values(array_map(self::sheetOf(...), $open));

        return OpenOpportunities::byLastActivity($sheets, $this->linkedExchangesOf($accountId, $sheets));
    }

    /**
     * @param list<OpportunitySheet> $sheets
     *
     * @return array<string, ExchangeFact> by exchange id
     */
    private function linkedExchangesOf(AccountId $accountId, array $sheets): array
    {
        $linked = [];
        foreach (array_merge(...array_map(static fn (OpportunitySheet $sheet): array => $sheet->exchangeIds, $sheets)) as $exchange) {
            $fact = $this->database->salesExchangeFact($accountId->value, $exchange);
            if (null !== $fact) {
                $linked[$exchange] = $fact;
            }
        }

        return $linked;
    }

    public function historyOf(AccountId $accountId, HistoryFilter $filter, ?string $after, int $max): OpportunityHistory
    {
        $closed = array_filter($this->database->opportunities(), static fn (Opportunity $opportunity): bool => $opportunity->accountId()->equals($accountId) && null !== StateOf::the($opportunity)->objectOrNull('outcome', Outcome::class));

        return OpportunityHistory::lastClosedFirst(array_values(array_map(self::sheetOf(...), $closed)), $filter, $after, $max);
    }

    public function involving(AccountId $accountId, OrganizationId $organization): array
    {
        $involving = array_filter($this->database->opportunities(), static function (Opportunity $opportunity) use ($accountId, $organization): bool {
            $deal = StateOf::the($opportunity)->object('deal', Deal::class);

            return $opportunity->accountId()->equals($accountId) && ($deal->organization->equals($organization) || true === $deal->endClient?->equals($organization));
        });

        return array_values(array_map(self::sheetOf(...), $involving));
    }

    public function namingInterlocutor(AccountId $accountId, ContactId $contact): array
    {
        $naming = array_filter($this->database->opportunities(), static fn (Opportunity $opportunity): bool => $opportunity->accountId()->equals($accountId) && true === StateOf::the($opportunity)->object('deal', Deal::class)->interlocutor?->equals($contact));

        return array_values(array_map(self::sheetOf(...), $naming));
    }

    private static function sheetOf(Opportunity $opportunity): OpportunitySheet
    {
        $state = StateOf::the($opportunity);
        $deal = $state->object('deal', Deal::class);
        $outcome = $state->objectOrNull('outcome', Outcome::class);
        $stage = $state->value('stage');

        return new OpportunitySheet(
            id: $opportunity->id()->value,
            accountId: $opportunity->accountId()->value,
            name: $deal->name->value,
            organizationId: $deal->organization->value,
            endClientId: $deal->endClient?->value,
            interlocutorId: $deal->interlocutor?->value,
            openedFromExchangeId: $deal->openedFrom?->value,
            stage: $stage instanceof OpportunityStage ? $stage->value : throw new \UnexpectedValueException('An opportunity has a stage'),
            dailyRate: $deal->engagement->dailyRate,
            startsOn: $deal->engagement->startsOn,
            days: $deal->engagement->days,
            estimatedAmount: $deal->engagement->estimatedAmount(),
            notes: $state->stringOrNull('notes'),
            stages: array_map(static fn (StageEntry $entry): StageInSheet => new StageInSheet($entry->stage->value, $entry->enteredAt), $state->listOf('stages', StageEntry::class)),
            outcome: null === $outcome ? null : ($outcome->isWon() ? 'won' : 'lost'),
            lossReason: $outcome?->lossReason?->value,
            lossComment: $outcome?->comment,
            closedAt: $outcome?->closedAt,
            possibleIntents: array_map(static fn (OpportunityIntent $intent): string => $intent->name, OpportunityPossibilities::given(closed: null !== $outcome)),
            authorId: $state->object('author', MemberId::class)->value,
            createdAt: $state->object('createdAt', \DateTimeImmutable::class),
            modifiedAt: $state->object('modifiedAt', \DateTimeImmutable::class),
            lastActivityAt: $state->object('lastActivityAt', \DateTimeImmutable::class),
            exchangeIds: array_map(static fn (ExchangeId $exchange): string => $exchange->value, $state->listOf('exchanges', ExchangeId::class)),
        );
    }
}
