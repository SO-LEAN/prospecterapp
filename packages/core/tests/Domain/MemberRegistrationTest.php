<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Domain\Event\MemberRegistered;
use Prospecter\Core\Accounts\Domain\Exception\AdministratorsOnly;
use Prospecter\Core\Accounts\Domain\Exception\MemberWithoutRole;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\Newcomer;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\StateOf;

/**
 * Only an administrator registers a member. The registration records what happened.
 */
class MemberRegistrationTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string NEW_MEMBER = '0190a1c0-0000-7000-8000-0000000000cc';
    private const string NEW_PROFILE = '0190a1c0-0000-7000-8000-0000000000dd';

    public function testTheFounderRegistersThemselves(): void
    {
        $founder = Member::registerTheFounder(new MemberId(self::NEW_MEMBER), new AccountId(self::ACCOUNT), new ProfileId(self::NEW_PROFILE), new \DateTimeImmutable('2026-10-20 14:00'));

        $this->assertEquals([new MemberRegistered(new AccountId(self::ACCOUNT), new MemberId(self::NEW_MEMBER), new MemberId(self::NEW_MEMBER), new ProfileId(self::NEW_PROFILE), new \DateTimeImmutable('2026-10-20 14:00'))], $founder->releaseEvents());
    }

    public function testThePersonWhoseSignUpIsAttachedRegistersThemselves(): void
    {
        $member = Member::registerFromSignUp(new AccountId(self::ACCOUNT), new Newcomer(new MemberId(self::NEW_MEMBER), new ProfileId(self::NEW_PROFILE), [Role::Prospector]), new \DateTimeImmutable('2026-10-20 14:00'));

        $this->assertEquals([new MemberRegistered(new AccountId(self::ACCOUNT), new MemberId(self::NEW_MEMBER), new MemberId(self::NEW_MEMBER), new ProfileId(self::NEW_PROFILE), new \DateTimeImmutable('2026-10-20 14:00'))], $member->releaseEvents());
    }

    public function testThePersonWhoseSignUpIsAttachedSignsInAndWorksWithTheirRoles(): void
    {
        $member = Member::registerFromSignUp(new AccountId(self::ACCOUNT), new Newcomer(new MemberId(self::NEW_MEMBER), new ProfileId(self::NEW_PROFILE), [Role::Admin, Role::PersonalData]), new \DateTimeImmutable('2026-10-20 14:00'));

        $this->assertSame([Role::User, Role::PersonalData, Role::Admin], StateOf::the($member)->listOf('roles', Role::class));
    }

    public function testARegistrationByAnAdministratorRecordsIt(): void
    {
        $member = $this->registerBy($this->memberWith(...Role::cases()));

        $this->assertEquals(
            [new MemberRegistered(new AccountId(self::ACCOUNT), new MemberId('0190a1c0-0000-7000-8000-0000000000aa'), new MemberId(self::NEW_MEMBER), new ProfileId(self::NEW_PROFILE), new \DateTimeImmutable('2026-10-20 14:00'))],
            $member->releaseEvents(),
        );
    }

    /**
     * @param list<Role> $roles
     */
    #[DataProvider('membersWhoAreNoAdministrator')]
    public function testOnlyAnAdministratorRegistersAMember(array $roles): void
    {
        $this->expectException(AdministratorsOnly::class);

        $this->registerBy($this->memberWith(...$roles));
    }

    /**
     * @return iterable<string, array{list<Role>}>
     */
    public static function membersWhoAreNoAdministrator(): iterable
    {
        yield 'a prospector' => [[Role::User, Role::Prospector]];
        yield 'a manager of personal data' => [[Role::User, Role::Prospector, Role::PersonalData]];
    }

    /**
     * @param list<Role> $roles
     */
    #[DataProvider('rolesWithoutAWorkingOne')]
    public function testAMemberNeedsAWorkingRole(array $roles): void
    {
        try {
            Member::registerBy($this->memberWith(...Role::cases()), new Newcomer(new MemberId(self::NEW_MEMBER), new ProfileId(self::NEW_PROFILE), $roles), new \DateTimeImmutable('2026-10-20 14:00'));
            $this->fail('The registration should have been refused');
        } catch (MemberWithoutRole $refusal) {
            $this->assertSame(['A member needs at least one role: prospector, personal data or administrator', 'roles'], [$refusal->getMessage(), $refusal->field]);
        }
    }

    /**
     * @return iterable<string, array{list<Role>}>
     */
    public static function rolesWithoutAWorkingOne(): iterable
    {
        yield 'no role' => [[]];
        yield 'only the right to sign in' => [[Role::User]];
    }

    private function memberWith(Role ...$roles): Member
    {
        return Member::register(new MemberId('0190a1c0-0000-7000-8000-0000000000aa'), new AccountId(self::ACCOUNT), new ProfileId('0190a1c0-0000-7000-8000-0000000000bb'), ...$roles);
    }

    private function registerBy(Member $administrator): Member
    {
        return Member::registerBy($administrator, new Newcomer(new MemberId(self::NEW_MEMBER), new ProfileId(self::NEW_PROFILE), [Role::Prospector]), new \DateTimeImmutable('2026-10-20 14:00'));
    }
}
