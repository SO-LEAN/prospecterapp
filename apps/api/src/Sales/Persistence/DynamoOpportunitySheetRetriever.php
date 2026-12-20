<?php

declare(strict_types=1);

namespace App\Sales\Persistence;

use App\Shared\Persistence\Table;
use Prospecter\Core\Sales\Application\Opportunity\HistoryFilter;
use Prospecter\Core\Sales\Application\Opportunity\OpportunityHistory;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfExchangeRetriever;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfInterlocutorRetriever;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfOrganizationRetriever;
use Prospecter\Core\Sales\Application\Port\OpportunitySheetRetriever;
use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads an account's opportunities whole from its partition, and filters them (ADR 0263): an account keeps a few
 * hundred of them at most, as it keeps its campaigns (ADR 0144).
 */
final readonly class DynamoOpportunitySheetRetriever implements OpportunitySheetRetriever, OpportunitiesOfOrganizationRetriever, OpportunitiesOfInterlocutorRetriever, OpportunitiesOfExchangeRetriever
{
    public function __construct(#[Target] private Table $salesTable)
    {
    }

    public function get(AccountId $accountId, OpportunityId $id): OpportunitySheet
    {
        $document = $this->salesTable->item(SalesKeys::account($accountId->value), SalesKeys::opportunity($id->value))['opportunity'] ?? throw UnknownOpportunity::identifiedBy($id);

        return OpportunityDocument::sheet($document);
    }

    public function openOf(AccountId $accountId): array
    {
        return array_values(array_filter($this->ofAccount($accountId), static fn (OpportunitySheet $opportunity): bool => null === $opportunity->outcome));
    }

    public function historyOf(AccountId $accountId, HistoryFilter $filter, ?string $after, int $max): OpportunityHistory
    {
        $closed = array_values(array_filter($this->ofAccount($accountId), static fn (OpportunitySheet $opportunity): bool => null !== $opportunity->outcome));

        return OpportunityHistory::lastClosedFirst($closed, $filter, $after, $max);
    }

    public function involving(AccountId $accountId, OrganizationId $organization): array
    {
        return array_values(array_filter($this->ofAccount($accountId), static fn (OpportunitySheet $opportunity): bool => in_array($organization->value, [$opportunity->organizationId, $opportunity->endClientId], true)));
    }

    public function namingInterlocutor(AccountId $accountId, ContactId $contact): array
    {
        return array_values(array_filter($this->ofAccount($accountId), static fn (OpportunitySheet $opportunity): bool => $contact->value === $opportunity->interlocutorId));
    }

    public function dealingWith(AccountId $accountId, OrganizationId $organization): array
    {
        $dealing = array_filter($this->ofAccount($accountId), static fn (OpportunitySheet $opportunity): bool => $organization->value === $opportunity->organizationId);

        return array_values(array_map(static fn (OpportunitySheet $opportunity): string => $opportunity->id, $dealing));
    }

    public function naming(AccountId $accountId, ContactId $interlocutor): array
    {
        return array_map(static fn (OpportunitySheet $opportunity): string => $opportunity->id, $this->namingInterlocutor($accountId, $interlocutor));
    }

    public function linking(AccountId $accountId, ExchangeId $exchange): array
    {
        $linking = array_filter($this->ofAccount($accountId), static fn (OpportunitySheet $opportunity): bool => in_array($exchange->value, $opportunity->exchangeIds, true));

        return array_values(array_map(static fn (OpportunitySheet $opportunity): string => $opportunity->id, $linking));
    }

    /**
     * @return list<OpportunitySheet>
     */
    private function ofAccount(AccountId $accountId): array
    {
        $items = $this->salesTable->queryBetween(SalesKeys::account($accountId->value), null, ...SalesKeys::opportunities());

        return array_map(static fn (array $item): OpportunitySheet => OpportunityDocument::sheet($item['opportunity']), $items);
    }
}
