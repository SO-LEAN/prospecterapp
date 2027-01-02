<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Application\Port\MemberRetriever;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\MemberResponse;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Rule\AdministrationRight;
use Prospecter\Core\Accounts\Domain\Rule\PersonalDataRight;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class DynamoMemberRetriever implements MemberRetriever
{
    public function __construct(#[Target] private Table $accountsTable)
    {
    }

    /**
     * @param list<MemberId> $ids
     */
    public function ofIds(array $ids): array
    {
        $documents = array_map(static fn (array $item): array => Typed::document($item['member']), $this->accountsTable->items(array_map(static fn (MemberId $id): array => [AccountsKeys::member($id->value), AccountsKeys::MEMBER], $ids)));
        $accounts = $this->accountsOf($documents);
        $members = [];

        foreach ($documents as $document) {
            $id = Typed::string($document['id']);
            $accountId = Typed::string($document['accountId']);
            $roles = array_map(Role::from(...), Typed::strings($document['roles']));
            $reminders = RemindersDocument::restore($document['reminders'] ?? null);
            $members[$id] = new MemberResponse($id, $accountId, Typed::string($document['personId']), PersonalDataRight::isGrantedBy(...$roles), AdministrationRight::isGrantedBy(...$roles), $reminders->enabled ? $reminders->delay->value : null, $accounts[$accountId]['name'] ?? null, $accounts[$accountId]['logoUrl'] ?? null, Language::ofChoice(Typed::stringOrNull($document['language'] ?? null))->code());
        }

        return $members;
    }

    /**
     * @param list<array<string, mixed>> $members
     *
     * @return array<string, array{name: ?string, logoUrl: ?string}> by account id
     */
    private function accountsOf(array $members): array
    {
        $accountIds = array_values(array_unique(array_map(static fn (array $member): string => Typed::string($member['accountId']), $members)));
        $accounts = [];
        foreach ($this->accountsTable->items(array_map(static fn (string $id): array => [AccountsKeys::account($id), AccountsKeys::ACCOUNT], $accountIds)) as $item) {
            $account = Typed::document($item['account']);
            $accounts[Typed::string($account['id'])] = ['name' => Documents::legalIdentityOf($account['legalIdentity'])->corporateName, 'logoUrl' => Documents::fileOf($account['logo'])?->url];
        }

        return $accounts;
    }
}
