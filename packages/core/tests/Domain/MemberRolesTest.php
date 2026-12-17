<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Domain\Event\MemberRolesChanged;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An administrator changes the roles a member works with. The change records what happened.
 */
final class MemberRolesTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string ADMINISTRATOR = '0190a1c0-0000-7000-8000-0000000000ad';
    private const string MEMBER = '0190a1c0-0000-7000-8000-0000000000aa';

    public function testAChangeOfTheRolesRecordsWhoChangedThemAndTheRolesGiven(): void
    {
        $administrator = Member::register(new MemberId(self::ADMINISTRATOR), new AccountId(self::ACCOUNT), new ProfileId('0190a1c0-0000-7000-8000-0000000000bc'), ...Role::cases());
        $member = Member::register(new MemberId(self::MEMBER), new AccountId(self::ACCOUNT), new ProfileId('0190a1c0-0000-7000-8000-0000000000bb'), Role::User, Role::Prospector);

        $member->changeRolesBy($administrator, [Role::PersonalData, Role::Prospector], at: new \DateTimeImmutable('2026-12-17 10:00'));

        $this->assertEquals(
            [new MemberRolesChanged(new AccountId(self::ACCOUNT), new MemberId(self::ADMINISTRATOR), new MemberId(self::MEMBER), ['ROLE_USER', 'ROLE_PROSPECTOR', 'ROLE_PERSONAL_DATA'], new \DateTimeImmutable('2026-12-17 10:00'))],
            $member->releaseEvents(),
        );
    }
}
