<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Domain\Event\PlatformsChanged;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\Platform;
use Prospecter\Core\Accounts\Domain\Model\Platforms;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Link\NotAWebAddress;

/**
 * A member keeps the addresses of their prospecting platforms. A change to them records what happened.
 */
final class MemberPlatformsTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string MEMBER = '0190a1c0-0000-7000-8000-0000000000aa';

    public function testAChangeOfThePlatformsRecordsIt(): void
    {
        $member = Member::register(new MemberId(self::MEMBER), new AccountId(self::ACCOUNT), new ProfileId('0190a1c0-0000-7000-8000-0000000000bb'), Role::User, Role::Prospector);

        $member->changePlatforms(Platforms::at(['https://www.malt.fr/']), at: new \DateTimeImmutable('2026-12-01 10:00'));

        $this->assertEquals([new PlatformsChanged(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new \DateTimeImmutable('2026-12-01 10:00'))], $member->releaseEvents());
    }

    public function testThePlatformsKeepTheirOrder(): void
    {
        $this->assertSame(['https://collective.work', 'https://www.malt.fr/'], Platforms::at(['https://collective.work', 'https://www.malt.fr/'])->addresses());
    }

    public function testAnAddressWithoutASchemeOpensOverHttps(): void
    {
        $this->assertSame('https://www.malt.fr/', Platform::at('www.malt.fr/')->address);
    }

    public function testAnAddressLosesItsSurroundingSpaces(): void
    {
        $this->assertSame('https://www.malt.fr/', Platform::at('  https://www.malt.fr/ ')->address);
    }

    public function testAPlatformGivenTwiceIsKeptOnceAtItsFirstPlace(): void
    {
        $this->assertSame(['https://www.malt.fr/', 'https://collective.work'], Platforms::at(['www.malt.fr/', 'https://collective.work', 'https://www.malt.fr/'])->addresses());
    }

    public function testAPlatformIsNamedByItsDomainWithoutWww(): void
    {
        $this->assertSame('free-work.com', Platform::at('https://www.Free-Work.com/fr/tech-it/jobs?query=php#top')->host());
    }

    public function testAPlatformKeepsTheSubdomainOtherThanWwwInItsName(): void
    {
        $this->assertSame('fr.linkedin.com', Platform::at('fr.linkedin.com')->host());
    }

    public function testWhatIsNoWebAddressIsRefusedOnThePlatforms(): void
    {
        try {
            Platforms::at(['https://www.linkedin.com/', 'malt']);
            $this->fail('The platform should have been refused');
        } catch (NotAWebAddress $refusal) {
            $this->assertSame(['"malt" is not the address of a web page', 'platforms', ['link' => 'malt']], [$refusal->getMessage(), $refusal->field, $refusal->context]);
        }
    }
}
