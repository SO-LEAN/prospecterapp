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
use Prospecter\Core\SharedKernel\Domain\Language\Language;
use Symfony\Component\DependencyInjection\Attribute\Target;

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
            'language' => self::languageOf(Typed::stringOrNull($document['language'] ?? null)),
            'removedAt' => Documents::momentOfOrNone(Typed::stringOrNull($document['removedAt'] ?? null)),
        ]);
    }

    private static function languageOf(?string $code): ?Language
    {
        return null === $code ? null : Language::ofCode($code);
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
            'language' => Typed::objectOrNull($state['language'], Language::class)?->code(),
            'removedAt' => Documents::momentOrNone(Typed::objectOrNull($state['removedAt'], \DateTimeImmutable::class)),
        ];

        $this->accountsTable->transact([
            $this->accountsTable->putting(self::itemOf($document)),
            ...$this->rolesRevisedBy($document),
        ]);
    }

    /**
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

    /** @return array<string, mixed>|null */
    private function rolesOf(string $account): ?array
    {
        return $this->accountsTable->item(AccountsKeys::membersOf($account), AccountsKeys::ROLES);
    }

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

    public function writeTheKeysAgain(): int
    {
        $items = $this->accountsTable->scan(AccountsKeys::MEMBER.'#');
        $this->accountsTable->batch(array_map(static fn (array $item): array => self::itemOf(Typed::document($item['member'])), $items));

        return count($items);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array{PK: string, SK: string, ...<string, mixed>}
     */
    private static function itemOf(array $document): array
    {
        $id = Typed::string($document['id']);
        $item = ['PK' => AccountsKeys::member($id), 'SK' => AccountsKeys::MEMBER, 'member' => $document];

        return self::isRemoved($document) ? $item : [...$item, 'GSI1PK' => AccountsKeys::membersOf(Typed::string($document['accountId'])), 'GSI1SK' => $id];
    }
}
