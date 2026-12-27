<?php

declare(strict_types=1);

namespace Tests\Core\Application\Accounts;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Application\Account\DiscardRemovedAccountLogo\DiscardRemovedAccountLogo;
use Prospecter\Core\Accounts\Application\Policy\DiscardRemovedAccountLogoPolicy;
use Prospecter\Core\Accounts\Domain\Event\AccountLogoRemoved;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

class DiscardRemovedAccountLogoPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string LOGO = 'https://storage.test/solean.png';
    private const string AT = '2026-12-07 09:00 UTC';

    public function testARemovedAccountLogosFileLeavesTheStorage(): void
    {
        $removed = new AccountLogoRemoved(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), self::LOGO, new \DateTimeImmutable(self::AT));

        $this->assertEquals(new DiscardRemovedAccountLogo(self::LOGO, new \DateTimeImmutable(self::AT)), new DiscardRemovedAccountLogoPolicy()($removed));
    }
}
