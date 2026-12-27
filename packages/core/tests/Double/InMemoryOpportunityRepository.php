<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class InMemoryOpportunityRepository implements OpportunityRepository
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function get(AccountId $accountId, OpportunityId $id): Opportunity
    {
        return $this->find($accountId, $id) ?? throw UnknownOpportunity::identifiedBy($id);
    }

    /**
     * The scenarios' view of an opportunity: null when the account has none with this id.
     */
    public function find(AccountId $accountId, OpportunityId $id): ?Opportunity
    {
        return $this->database->opportunity($accountId->value, $id->value);
    }

    /**
     * The scenarios' view of an account's opportunities, in no order.
     *
     * @return list<Opportunity>
     */
    public function of(AccountId $accountId): array
    {
        return array_values(array_filter($this->database->opportunities(), static fn (Opportunity $opportunity): bool => $opportunity->accountId()->equals($accountId)));
    }

    public function save(Opportunity $opportunity): void
    {
        $this->database->storeOpportunity($opportunity);
    }

    public function remove(Opportunity $opportunity): void
    {
        $this->database->forgetOpportunity($opportunity);
    }
}
