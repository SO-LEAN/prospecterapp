<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Hydrator;
use App\Shared\Persistence\Revision;
use App\Shared\Persistence\Table;
use App\Shared\Persistence\Write;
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
            'removedAt' => Documents::momentOfOrNone(Typed::stringOrNull($document['removedAt'] ?? null)),
        ]);
    }

    public function save(Member $member): void
    {
        $state = Hydrator::stateOf($member);
        $document = [
            'id' => Typed::object($state['id'], MemberId::class)->value,
            'accountId' => Typed::object($state['accountId'], AccountId::class)->value,
            'personId' => Typed::object($state['personId'], ProfileId::class)->value,
            'roles' => array_map(static fn (Role $role): string => $role->value, Typed::objects($state['roles'], Role::class)),
            'reminders' => RemindersDocument::of(Typed::object($state['reminders'], Reminders::class)),
            'platforms' => PlatformsDocument::of(Typed::object($state['platforms'], Platforms::class)),
            'removedAt' => Documents::momentOrNone(Typed::objectOrNull($state['removedAt'], \DateTimeImmutable::class)),
        ];

        $this->accountsTable->transact([
            $this->accountsTable->putting(self::itemOf($document)),
            ...$this->rolesRevisedBy($document),
        ]);
    }

    /**
     * The safety net of `AccountAdministrators` (ADR 0039): a member whose roles change, who is removed or who comes
     * back moves their account's roles item to its next revision, on condition that it is still at the revision the
     * unit read. Two such changes in one account that read the same revision cannot both commit.
     *
     * @param array<string, mixed> $document
     *
     * @return list<Write>
     */
    private function rolesRevisedBy(array $document): array
    {
        $stored = $this->accountsTable->item(AccountsKeys::member(Typed::string($document['id'])), AccountsKeys::MEMBER);

        if (null !== $stored && self::sameRolesAndPresence(Typed::document($stored['member']), $document)) {
            return [];
        }

        $roles = $this->rolesOf(Typed::string($document['accountId']));

        return [$this->accountsTable->revising(['PK' => AccountsKeys::membersOf(Typed::string($document['accountId'])), 'SK' => AccountsKeys::ROLES, Revision::ATTRIBUTE => Revision::after($roles)])];
    }

    /**
     * @param array<string, mixed> $stored
     * @param array<string, mixed> $document
     */
    private static function sameRolesAndPresence(array $stored, array $document): bool
    {
        return $stored['roles'] === $document['roles'] && self::isRemoved($stored) === self::isRemoved($document);
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function isRemoved(array $document): bool
    {
        return null !== ($document['removedAt'] ?? null);
    }

    /**
     * Reads the account's roles item, which the open unit then locks on the revision read (ADR 0181).
     *
     * @return array<string, mixed>|null
     */
    private function rolesOf(string $account): ?array
    {
        return $this->accountsTable->item(AccountsKeys::membersOf($account), AccountsKeys::ROLES);
    }

    /**
     * The open unit then commits only while no other role change moved the item it read (ADR 0181).
     */
    private function lockTheRolesOf(string $account): void
    {
        $this->rolesOf($account);
    }

    public function isAdministeredByAnotherThan(AccountId $account, MemberId $member): bool
    {
        $this->lockTheRolesOf($account->value);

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
     * it. A removed member stays out of the listing. It returns how many it wrote.
     */
    public function writeTheKeysAgain(): int
    {
        $items = $this->accountsTable->scan(AccountsKeys::MEMBER.'#');
        $this->accountsTable->batch(array_map(static fn (array $item): array => self::itemOf(Typed::document($item['member'])), $items));

        return count($items);
    }

    /**
     * A removed member keeps their item, without the key that lists them in their account (ADR 0075).
     *
     * @param array<string, mixed> $document
     *
     * @return array{PK: string, SK: string, ...}
     */
    private static function itemOf(array $document): array
    {
        $id = Typed::string($document['id']);
        $item = ['PK' => AccountsKeys::member($id), 'SK' => AccountsKeys::MEMBER, 'member' => $document];

        return self::isRemoved($document) ? $item : [...$item, 'GSI1PK' => AccountsKeys::membersOf(Typed::string($document['accountId'])), 'GSI1SK' => $id];
    }
}
