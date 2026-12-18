<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Domain\Event\MemberReinstated;
use Prospecter\Core\Accounts\Domain\Event\MemberRemoved;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An administrator removes a member, then may invite them back. Each gesture records what happened.
 */
final class MemberRemovalTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string ADMINISTRATOR = '0190a1c0-0000-7000-8000-0000000000ad';
    private const string MEMBER = '0190a1c0-0000-7000-8000-0000000000aa';

    public function testARemovalRecordsWhoRemovedWhom(): void
    {
        $member = $this->member();

        $member->removeBy($this->administrator(), at: new \DateTimeImmutable('2026-12-17 10:00'));

        $this->assertEquals([new MemberRemoved(new AccountId(self::ACCOUNT), new MemberId(self::ADMINISTRATOR), new MemberId(self::MEMBER), new \DateTimeImmutable('2026-12-17 10:00'))], $member->releaseEvents());
    }

    public function testAReinstatementRecordsWhoInvitedTheMemberBackAndTheRolesGiven(): void
    {
        $member = $this->member();
        $member->removeBy($this->administrator(), at: new \DateTimeImmutable('2026-12-17 10:00'));
        $member->releaseEvents();

        $member->reinstateBy($this->administrator(), [Role::PersonalData], at: new \DateTimeImmutable('2026-12-18 10:00'));

        $this->assertEquals([new MemberReinstated(new AccountId(self::ACCOUNT), new MemberId(self::ADMINISTRATOR), new MemberId(self::MEMBER), ['ROLE_USER', 'ROLE_PERSONAL_DATA'], new \DateTimeImmutable('2026-12-18 10:00'))], $member->releaseEvents());
    }

    private function administrator(): Member
    {
        return Member::register(new MemberId(self::ADMINISTRATOR), new AccountId(self::ACCOUNT), new ProfileId('0190a1c0-0000-7000-8000-0000000000bc'), ...Role::cases());
    }

    private function member(): Member
    {
        return Member::register(new MemberId(self::MEMBER), new AccountId(self::ACCOUNT), new ProfileId('0190a1c0-0000-7000-8000-0000000000bb'), Role::User, Role::Prospector);
    }
}
