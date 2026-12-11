<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Revision;
use App\Shared\Persistence\Table;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Keeps each organization's follow-up under `FOLLOW_UPS#<account>` / `ORGANIZATION#<id>`, so that an account's
 * follow-ups are read in one partition. A follow-up is written under the lock of the revision it read (ADR 0181).
 */
final readonly class DynamoFollowUpRepository implements FollowUpRepository
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function save(FollowUp $followUp): void
    {
        $partition = FollowUpKeys::ofAccount($followUp->accountId()->value);
        $sortKey = FollowUpKeys::organization($followUp->organization()->value);
        $stored = $this->prospectingTable->item($partition, $sortKey);
        $document = FollowUpDocument::of($followUp);
        if (self::alreadyKeeps($stored, $document)) {
            return;
        }

        $this->prospectingTable->transact([$this->prospectingTable->revising([
            'PK' => $partition,
            'SK' => $sortKey,
            'followUp' => $document,
            Revision::ATTRIBUTE => Revision::after($stored),
        ])]);
    }

    /**
     * The table may give the document's attributes back in another order, so the comparison ignores it.
     *
     * @param array<string, mixed>|null $stored
     * @param array<string, mixed>      $document
     */
    private static function alreadyKeeps(?array $stored, array $document): bool
    {
        return null !== $stored && $document == $stored['followUp'];
    }

    public function remove(AccountId $accountId, OrganizationId $organization): void
    {
        $this->prospectingTable->transact([$this->prospectingTable->deleting(FollowUpKeys::ofAccount($accountId->value), FollowUpKeys::organization($organization->value))]);
    }

    /**
     * @param list<OrganizationId> $organizations
     */
    public function ofOrganizations(AccountId $accountId, array $organizations): array
    {
        $partition = FollowUpKeys::ofAccount($accountId->value);
        $items = $this->prospectingTable->items(array_map(static fn (OrganizationId $organization): array => [$partition, FollowUpKeys::organization($organization->value)], $organizations));

        return array_map(static fn (array $item): FollowUp => FollowUpDocument::followUp($item['followUp']), $items);
    }

    public function ofAccount(AccountId $accountId): array
    {
        return array_map(static fn (array $item): FollowUp => FollowUpDocument::followUp($item['followUp']), $this->prospectingTable->query(FollowUpKeys::ofAccount($accountId->value)));
    }
}
