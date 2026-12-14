<?php

declare(strict_types=1);

namespace Tests\Core\Application\Accounts;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Application\Account\OpenTheSignedUpAccount\OpenTheSignedUpAccount;
use Prospecter\Core\Accounts\Application\Policy\OpenTheAcceptedAccountPolicy;
use Prospecter\Core\Accounts\Domain\Event\SignUpAccepted;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final class OpenTheAcceptedAccountPolicyTest extends TestCase
{
    private const string ACCOUNT = '019b0000-0000-7000-8000-000000000001';
    private const string SIGN_UP = '019b0000-0000-7000-8000-000000000002';
    private const string PROFILE = '019b0000-0000-7000-8000-000000000003';
    private const string AT = '2026-12-14 10:00 UTC';

    public function testAnAcceptedSignUpOpensItsAccountWithItsFounderSProfile(): void
    {
        $accepted = new SignUpAccepted(new AccountId(self::ACCOUNT), new SignUpId(self::SIGN_UP), new ProfileId(self::PROFILE), new \DateTimeImmutable(self::AT));

        $this->assertEquals(new OpenTheSignedUpAccount(self::SIGN_UP, self::ACCOUNT, self::PROFILE, new \DateTimeImmutable(self::AT)), new OpenTheAcceptedAccountPolicy()($accepted));
    }
}
