<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Hydrator;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\Platforms;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Reminders;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * The members in the Accounts table (ADR 0048). Each member is a document under `MEMBER#<id>` / `MEMBER`.
 */
final readonly class DynamoMemberRepository implements MemberRepository
{
    public function __construct(#[Target] private Table $accountsTable)
    {
    }

    public function get(MemberId $id): Member
    {
        $item = $this->accountsTable->item(AccountsKeys::member($id->value), AccountsKeys::MEMBER) ?? throw UnknownMember::identifiedBy($id);
        $document = Typed::document($item['member']);

        return Hydrator::restore(Member::class, [
            'id' => new MemberId(Typed::string($document['id'])),
            'accountId' => new AccountId(Typed::string($document['accountId'])),
            'personId' => new ProfileId(Typed::string($document['personId'])),
            'roles' => array_map(Role::from(...), Typed::strings($document['roles'])),
            'reminders' => RemindersDocument::restore($document['reminders'] ?? null),
            'platforms' => PlatformsDocument::restore($document['platforms'] ?? null),
        ]);
    }

    public function save(Member $member): void
    {
        $state = Hydrator::stateOf($member);

        $this->accountsTable->transact([$this->accountsTable->putting(self::itemOf([
            'id' => Typed::object($state['id'], MemberId::class)->value,
            'accountId' => Typed::object($state['accountId'], AccountId::class)->value,
            'personId' => Typed::object($state['personId'], ProfileId::class)->value,
            'roles' => array_map(static fn (Role $role): string => $role->value, Typed::objects($state['roles'], Role::class)),
            'reminders' => RemindersDocument::of(Typed::object($state['reminders'], Reminders::class)),
            'platforms' => PlatformsDocument::of(Typed::object($state['platforms'], Platforms::class)),
        ]))]);
    }

    public function isAdministeredByAnotherThan(AccountId $account, MemberId $member): bool
    {
        return array_any(
            $this->accountsTable->query(AccountsKeys::membersOf($account->value), Table::BY_GSI1),
            static fn (array $item): bool => self::isAnotherAdministrator(Typed::document($item['member']), $member),
        );
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function isAnotherAdministrator(array $document, MemberId $member): bool
    {
        return $member->value !== $document['id'] && in_array(Role::Admin->value, Typed::strings($document['roles']), true);
    }

    /**
     * Writes every member's item again, with the key that lists them in their account, for the members saved before
     * it. It returns how many it wrote.
     */
    public function writeTheKeysAgain(): int
    {
        $items = $this->accountsTable->scan(AccountsKeys::MEMBER.'#');
        $this->accountsTable->batch(array_map(static fn (array $item): array => self::itemOf(Typed::document($item['member'])), $items));

        return count($items);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array{PK: string, SK: string, ...}
     */
    private static function itemOf(array $document): array
    {
        $id = Typed::string($document['id']);

        return [
            'PK' => AccountsKeys::member($id),
            'SK' => AccountsKeys::MEMBER,
            'GSI1PK' => AccountsKeys::membersOf(Typed::string($document['accountId'])),
            'GSI1SK' => $id,
            'member' => $document,
        ];
    }
}
