<?php

declare(strict_types=1);

namespace Tests\App\Accounts;

use App\Accounts\Persistence\AccountsKeys;
use App\Accounts\Persistence\DynamoMemberRepository;
use App\Shared\Persistence\ConditionFailed;
use App\Shared\Persistence\DynamoUnitOfWork;
use App\Shared\Persistence\Revision;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\ReminderDelay;
use Prospecter\Core\Accounts\Domain\Model\Reminders;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The members in the Accounts table: who administers their account besides a member, and the account's roles item that
 * keeps two role changes from both leaving it without an administrator.
 */
class DynamoMemberRepositoryTest extends ApiTestCase
{
    public function testAnotherMemberAdministersTheAccount(): void
    {
        $account = new AccountId(self::newIdentity());
        $prospector = $this->aMemberIn($account, Role::User, Role::Prospector);
        $this->aMemberIn($account, ...Role::cases());

        $this->assertTrue($this->members()->isAdministeredByAnotherThan($account, $prospector));
    }

    public function testTheOnlyAdministratorIsNotAnother(): void
    {
        $account = new AccountId(self::newIdentity());
        $administrator = $this->aMemberIn($account, ...Role::cases());
        $this->aMemberIn($account, Role::User, Role::Prospector);
        $this->aMemberIn(new AccountId(self::newIdentity()), ...Role::cases());

        $this->assertFalse($this->members()->isAdministeredByAnotherThan($account, $administrator));
    }

    public function testTwoAdministratorsDemotingEachOtherMeanwhileCannotBothSucceed(): void
    {
        $account = new AccountId(self::newIdentity());
        $ada = $this->aMemberIn($account, ...Role::cases());
        $grace = $this->aMemberIn($account, ...Role::cases());
        $unitOfWork = self::service(DynamoUnitOfWork::class);
        $unitOfWork->begin();
        $demoted = $this->members()->get($grace);
        $demoted->changeRolesBy($this->members()->get($ada), [Role::Prospector], new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->assertTrue($this->members()->isAdministeredByAnotherThan($account, $grace));
        $this->anotherRequestDemotes($ada, by: $grace);
        $this->members()->save($demoted);

        try {
            $unitOfWork->commit();
            $this->fail('The demotion was expected to be cancelled');
        } catch (ConditionFailed) {
            $unitOfWork->discard();
        }

        $this->assertTrue($this->members()->get($grace)->administers());
    }

    public function testASaveThatChangesNoRoleLeavesTheAccountsRolesAsTheyWere(): void
    {
        $account = new AccountId(self::newIdentity());
        $ada = $this->aMemberIn($account, ...Role::cases());
        $member = $this->members()->get($ada);
        $member->changeReminders(new Reminders(false, ReminderDelay::HalfAnHour), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->members()->save($member);

        $this->assertSame(1, self::storedItem(self::tableOf('accounts'), AccountsKeys::membersOf($account->value), AccountsKeys::ROLES)[Revision::ATTRIBUTE]);
    }

    public function testARemovedAdministratorNoLongerAdministersTheAccount(): void
    {
        $account = new AccountId(self::newIdentity());
        $ada = $this->aMemberIn($account, ...Role::cases());
        $grace = $this->aMemberIn($account, ...Role::cases());

        $this->remove($grace, by: $ada);

        $this->assertFalse($this->members()->isAdministeredByAnotherThan($account, $ada));
    }

    public function testARemovalMovesTheAccountsRolesToTheirNextRevision(): void
    {
        $account = new AccountId(self::newIdentity());
        $ada = $this->aMemberIn($account, ...Role::cases());
        $grace = $this->aMemberIn($account, ...Role::cases());

        $this->remove($grace, by: $ada);

        $this->assertSame(3, self::storedItem(self::tableOf('accounts'), AccountsKeys::membersOf($account->value), AccountsKeys::ROLES)[Revision::ATTRIBUTE]);
    }

    public function testARemovedMemberIsReadBackRemoved(): void
    {
        $account = new AccountId(self::newIdentity());
        $ada = $this->aMemberIn($account, ...Role::cases());
        $grace = $this->aMemberIn($account, ...Role::cases());
        $this->remove($grace, by: $ada);

        $this->expectException(UnknownMember::class);

        $this->members()->get($grace)->removeBy($this->members()->get($ada), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
    }

    public function testAReinstatedAdministratorAdministersTheAccountAgain(): void
    {
        $account = new AccountId(self::newIdentity());
        $ada = $this->aMemberIn($account, ...Role::cases());
        $grace = $this->aMemberIn($account, ...Role::cases());
        $this->remove($grace, by: $ada);
        $reinstated = $this->members()->get($grace);

        $reinstated->reinstateBy($this->members()->get($ada), [Role::Admin], new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->members()->save($reinstated);

        $this->assertTrue($this->members()->isAdministeredByAnotherThan($account, $ada));
    }

    public function testWritingTheKeysAgainKeepsARemovedMemberOutOfTheirAccount(): void
    {
        $account = new AccountId(self::newIdentity());
        $ada = $this->aMemberIn($account, ...Role::cases());
        $grace = $this->aMemberIn($account, ...Role::cases());
        $this->remove($grace, by: $ada);

        self::service(DynamoMemberRepository::class)->writeTheKeysAgain();

        $this->assertFalse($this->members()->isAdministeredByAnotherThan($account, $ada));
    }

    private function remove(MemberId $member, MemberId $by): void
    {
        $removed = $this->members()->get($member);
        $removed->removeBy($this->members()->get($by), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->members()->save($removed);
    }

    private function anotherRequestDemotes(MemberId $member, MemberId $by): void
    {
        $members = new DynamoMemberRepository($this->asAnotherRequest(self::tableOf('accounts')));
        $demoted = $members->get($member);
        $demoted->changeRolesBy($members->get($by), [Role::Prospector], new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->assertTrue($members->isAdministeredByAnotherThan($demoted->accountId(), $member));
        $members->save($demoted);
    }

    private function aMemberIn(AccountId $account, Role ...$roles): MemberId
    {
        $member = Member::register(new MemberId(self::newIdentity()), $account, new ProfileId(self::newIdentity()), ...$roles);
        $this->members()->save($member);

        return $member->id();
    }

    private function members(): MemberRepository
    {
        return self::service(MemberRepository::class);
    }
}
