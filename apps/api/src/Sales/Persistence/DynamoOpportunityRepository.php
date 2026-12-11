<?php

declare(strict_types=1);

namespace App\Sales\Persistence;

use App\Shared\Persistence\Table;
use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/** An account's opportunities, in its partition of Sales' table (ADR 0263). */
final readonly class DynamoOpportunityRepository implements OpportunityRepository
{
    public function __construct(#[Target] private Table $salesTable)
    {
    }

    public function get(AccountId $accountId, OpportunityId $id): Opportunity
    {
        return $this->find($accountId, $id) ?? throw UnknownOpportunity::identifiedBy($id);
    }

    public function find(AccountId $accountId, OpportunityId $id): ?Opportunity
    {
        $document = $this->salesTable->item(SalesKeys::account($accountId->value), SalesKeys::opportunity($id->value))['opportunity'] ?? null;

        return null === $document ? null : OpportunityDocument::opportunity($document);
    }

    public function save(Opportunity $opportunity): void
    {
        $this->salesTable->transact([$this->salesTable->putting([
            'PK' => SalesKeys::account($opportunity->accountId()->value),
            'SK' => SalesKeys::opportunity($opportunity->id()->value),
            'opportunity' => OpportunityDocument::of($opportunity),
        ])]);
    }

    public function remove(Opportunity $opportunity): void
    {
        $this->salesTable->transact([$this->salesTable->deleting(SalesKeys::account($opportunity->accountId()->value), SalesKeys::opportunity($opportunity->id()->value))]);
    }
}
