<?php

declare(strict_types=1);

namespace Tests\App\Accounts;

use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The members in the Accounts table: who administers their account besides a member.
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
