<?php

declare(strict_types=1);

namespace Tests\Core\Application\Accounts;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Application\Member\RegisterTheAttachedMember\RegisterTheAttachedMember;
use Prospecter\Core\Accounts\Application\Policy\RegisterTheAttachedMemberPolicy;
use Prospecter\Core\Accounts\Domain\Event\SignUpAttached;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final class RegisterTheAttachedMemberPolicyTest extends TestCase
{
    private const string ACCOUNT = '019b0000-0000-7000-8000-000000000001';
    private const string SIGN_UP = '019b0000-0000-7000-8000-000000000002';
    private const string PROFILE = '019b0000-0000-7000-8000-000000000003';
    private const string AT = '2026-12-14 10:00 UTC';

    public function testTheAttachedPersonJoinsTheAccountUnderTheirSignUpSIdWithTheirProfileAndRoles(): void
    {
        $attached = new SignUpAttached(new AccountId(self::ACCOUNT), new SignUpId(self::SIGN_UP), new ProfileId(self::PROFILE), ['ROLE_PROSPECTOR', 'ROLE_ADMIN'], new \DateTimeImmutable(self::AT));

        $this->assertEquals(
            new RegisterTheAttachedMember(memberId: self::SIGN_UP, accountId: self::ACCOUNT, profileId: self::PROFILE, roles: ['ROLE_PROSPECTOR', 'ROLE_ADMIN'], executedAt: new \DateTimeImmutable(self::AT)),
            new RegisterTheAttachedMemberPolicy()($attached),
        );
    }
}
