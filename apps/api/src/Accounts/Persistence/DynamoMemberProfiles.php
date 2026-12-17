<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Every member of the platform with their profile's id, read in the `MEMBER#<id>` / `MEMBER` items that
 * `DynamoMemberRepository` writes. Only an operation that goes through every account reads it, from the console.
 */
final readonly class DynamoMemberProfiles
{
    public function __construct(#[Target] private Table $accountsTable)
    {
    }

    /**
     * @return array<string, string> the profiles' ids, by member id
     */
    public function all(): array
    {
        $members = array_map(static fn (array $item): array => Typed::document($item['member']), $this->accountsTable->scan(AccountsKeys::MEMBER.'#'));

        return array_column(array_map(static fn (array $member): array => [Typed::string($member['id']), Typed::string($member['personId'])], $members), 1, 0);
    }
}
