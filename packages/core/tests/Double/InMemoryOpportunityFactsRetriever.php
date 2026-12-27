<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Sales\Application\Port\OpportunityFactsRetriever;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\OpportunityFactsResponse;
use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\Outcome;
use Prospecter\Core\Sales\Domain\Model\StageEntry;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKeys;
use Prospecter\Core\SharedKernel\Domain\Search\Slice;

/**
 * Reads the facts of the opportunities that the in-memory repository saved, with their revision. The adapter reads
 * the table's items in the same way.
 */
final readonly class InMemoryOpportunityFactsRetriever implements OpportunityFactsRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function of(AccountId $accountId, OpportunityId $id): OpportunityFactsResponse
    {
        $opportunity = $this->database->opportunity($accountId->value, $id->value);

        return null === $opportunity ? throw UnknownOpportunity::identifiedBy($id) : $this->factsOf($opportunity);
    }

    public function sliceOf(AccountId $accountId, ?string $after, int $max): Slice
    {
        $kept = array_values(array_filter($this->database->opportunities(), static fn (Opportunity $opportunity): bool => $opportunity->accountId()->equals($accountId)));
        $slice = NewestFirst::slice($kept, static fn (Opportunity $opportunity): string => $opportunity->id()->value, static fn (): SearchKeys => new SearchKeys(null, null), null, $after, $max);

        return new Slice(array_map($this->factsOf(...), $slice->content), $slice->next);
    }

    private function factsOf(Opportunity $opportunity): OpportunityFactsResponse
    {
        $state = StateOf::the($opportunity);
        $stages = $state->listOf('stages', StageEntry::class);
        $outcome = $state->objectOrNull('outcome', Outcome::class);
        $deal = $state->object('deal', Deal::class);

        return new OpportunityFactsResponse(
            $opportunity->id()->value,
            $deal->organization->value,
            $this->database->revisionOf($opportunity->id()->value),
            true,
            array_map(static fn (StageEntry $entry): string => $entry->stage->value, $stages),
            array_map(static fn (StageEntry $entry): \DateTimeImmutable => $entry->enteredAt, $stages),
            null === $outcome ? null : ($outcome->isWon() ? 'won' : 'lost'),
            $outcome?->lossReason?->value,
            $outcome?->closedAt,
            $deal->interlocutor?->value,
        );
    }
}
