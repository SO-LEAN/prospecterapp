<?php

declare(strict_types=1);

namespace App\Sales\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Revision;
use App\Shared\Persistence\Table;
use Prospecter\Core\Sales\Application\Port\OpportunityFactsRetriever;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\OpportunityFactsResponse;
use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Search\Slice;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Descending sort keys list the newest first: the ids are UUID v7.
 */
final readonly class DynamoOpportunityFactsRetriever implements OpportunityFactsRetriever
{
    public function __construct(#[Target] private Table $salesTable)
    {
    }

    public function of(AccountId $accountId, OpportunityId $id): OpportunityFactsResponse
    {
        $item = $this->salesTable->item(SalesKeys::account($accountId->value), SalesKeys::opportunity($id->value));

        return null === $item ? throw UnknownOpportunity::identifiedBy($id) : OpportunityDocument::facts($item['opportunity'], Revision::of($item));
    }

    public function sliceOf(AccountId $accountId, ?string $after, int $max): Slice
    {
        $before = null === $after ? SalesKeys::opportunities()[1] : SalesKeys::opportunity($after);
        $items = $this->salesTable->query(SalesKeys::account($accountId->value), null, $before, $max + 1);

        return Documents::slice(array_map(static fn (array $item): OpportunityFactsResponse => OpportunityDocument::facts($item['opportunity'], Revision::of($item)), $items), $max, static fn (OpportunityFactsResponse $facts): string => $facts->opportunityId);
    }
}
