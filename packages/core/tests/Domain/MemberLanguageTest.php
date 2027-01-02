<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Domain\Event\LanguageChanged;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;
use Prospecter\Core\SharedKernel\Domain\Language\LanguageNotOffered;

/**
 * A member uses Prospecter in one of the offered languages. A change of their language records what happened.
 */
final class MemberLanguageTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string MEMBER = '0190a1c0-0000-7000-8000-0000000000aa';

    public function testAChangeOfTheLanguageRecordsIt(): void
    {
        $member = Member::register(new MemberId(self::MEMBER), new AccountId(self::ACCOUNT), new ProfileId('0190a1c0-0000-7000-8000-0000000000bb'), Role::User, Role::Prospector);

        $member->changeLanguage(Language::English, at: new \DateTimeImmutable('2026-12-30 10:00'));

        $this->assertEquals([new LanguageChanged(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), 'en', new \DateTimeImmutable('2026-12-30 10:00'))], $member->releaseEvents());
    }

    #[DataProvider('offeredLanguages')]
    public function testALanguageOffered(string $code, Language $language): void
    {
        $this->assertSame($language, Language::ofCode($code));
    }

    #[DataProvider('offeredLanguages')]
    public function testALanguageIsKnownByItsCode(string $code, Language $language): void
    {
        $this->assertSame($code, $language->code());
    }

    /**
     * @return iterable<string, array{string, Language}>
     */
    public static function offeredLanguages(): iterable
    {
        yield 'French' => ['fr', Language::French];
        yield 'English' => ['en', Language::English];
    }

    #[DataProvider('languagesNotOffered')]
    public function testNoOtherLanguage(string $code): void
    {
        $this->expectException(LanguageNotOffered::class);

        Language::ofCode($code);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function languagesNotOffered(): iterable
    {
        yield 'another language' => ['de'];
        yield 'a regional variant' => ['fr-FR'];
        yield 'no language' => [''];
    }

    public function testARefusedLanguageNamesTheCodeAsked(): void
    {
        try {
            Language::ofCode('de');
            $this->fail('The language should have been refused');
        } catch (LanguageNotOffered $refusal) {
            $this->assertSame(['Prospecter speaks French (fr) or English (en)', 'language', ['language' => 'de']], [$refusal->getMessage(), $refusal->field, $refusal->context]);
        }
    }
}
