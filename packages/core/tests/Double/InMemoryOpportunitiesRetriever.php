<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Sales\Application\Port\OpportunitiesOfExchangeRetriever;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfInterlocutorRetriever;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfOrganizationRetriever;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The DynamoDB retrievers in the scenarios: the opportunities that the repository saved, read without their getters.
 */
final readonly class InMemoryOpportunitiesRetriever implements OpportunitiesOfOrganizationRetriever, OpportunitiesOfInterlocutorRetriever, OpportunitiesOfExchangeRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function dealingWith(AccountId $accountId, OrganizationId $organization): array
    {
        return $this->idsOf($accountId, static fn (Deal $deal): bool => $deal->organization->equals($organization));
    }

    public function naming(AccountId $accountId, ContactId $interlocutor): array
    {
        return $this->idsOf($accountId, static fn (Deal $deal): bool => true === $deal->interlocutor?->equals($interlocutor));
    }

    public function linking(AccountId $accountId, ExchangeId $exchange): array
    {
        $ids = [];

        foreach ($this->database->opportunities() as $opportunity) {
            if ($opportunity->accountId()->equals($accountId) && $opportunity->links($exchange)) {
                $ids[] = $opportunity->id()->value;
            }
        }

        return $ids;
    }

    /**
     * @param \Closure(Deal): bool $matches
     *
     * @return list<string>
     */
    private function idsOf(AccountId $accountId, \Closure $matches): array
    {
        $ids = [];

        foreach ($this->database->opportunities() as $opportunity) {
            if ($opportunity->accountId()->equals($accountId) && $matches(StateOf::the($opportunity)->object('deal', Deal::class))) {
                $ids[] = $opportunity->id()->value;
            }
        }

        return $ids;
    }
}
