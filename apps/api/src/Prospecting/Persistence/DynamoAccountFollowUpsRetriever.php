<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\FollowUpSheet;
use Prospecter\Core\Prospecting\Application\Organization\AccountFollowUps;
use Prospecter\Core\Prospecting\Application\Port\AccountFollowUpsRetriever;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the account's follow-ups from `FOLLOW_UPS#<account>` in one query, then their organizations' items in
 * `BatchGetItem`s, keeping the names of those `GSI1` still lists in the account. It restores neither (ADR 0088).
 */
final readonly class DynamoAccountFollowUpsRetriever implements AccountFollowUpsRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function of(AccountId $accountId): AccountFollowUps
    {
        $followUps = array_map(static fn (array $item): FollowUpSheet => FollowUpDocument::sheet($item['followUp']), $this->prospectingTable->query(FollowUpKeys::ofAccount($accountId->value)));

        return new AccountFollowUps($followUps, $this->namesOf($accountId, $followUps));
    }

    /**
     * @param list<FollowUpSheet> $followUps
     *
     * @return array<string, string>
     */
    private function namesOf(AccountId $accountId, array $followUps): array
    {
        $items = $this->prospectingTable->itemsInTheOrderOf(array_map(static fn (FollowUpSheet $followUp): string => OrganizationKeys::organization($followUp->organizationId), $followUps), OrganizationKeys::ORGANIZATION);
        $account = OrganizationKeys::ofAccount($accountId->value);
        $documents = Typed::documents(array_column(array_filter($items, static fn (array $item): bool => $account === $item['GSI1PK']), 'organization'));

        return array_column(array_map(static fn (array $document): array => [Typed::string($document['id']), Documents::legalIdentityOf($document['legalIdentity'])->fullName()], $documents), 1, 0);
    }
}
