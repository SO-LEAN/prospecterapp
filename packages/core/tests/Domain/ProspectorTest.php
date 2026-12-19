<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * A holder hands a contact to attach only to another member of their account who manages personal data (ADR 0146).
 */
final class ProspectorTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string ME = '0190a1c0-0000-7000-8000-000000000002';
    private const string COLLEAGUE = '0190a1c0-0000-7000-8000-000000000003';
    private const string ANOTHER_ACCOUNT = '0190a1c0-0000-7000-8000-000000000004';

    public function testAColleagueWhoManagesPersonalDataMayReceiveAContactToAttach(): void
    {
        $this->assertTrue(self::member(self::COLLEAGUE, self::ACCOUNT, true)->mayReceiveAContactToAttachFrom(self::me()));
    }

    public function testTheHolderDoesNotReceiveTheirOwnContactToAttach(): void
    {
        $this->assertFalse(self::me()->mayReceiveAContactToAttachFrom(self::me()));
    }

    public function testAMemberOfAnotherAccountDoesNotReceiveAContactToAttach(): void
    {
        $this->assertFalse(self::member(self::COLLEAGUE, self::ANOTHER_ACCOUNT, true)->mayReceiveAContactToAttachFrom(self::me()));
    }

    public function testAColleagueWithoutTheRightToManagePersonalDataDoesNotReceiveAContactToAttach(): void
    {
        $this->assertFalse(self::member(self::COLLEAGUE, self::ACCOUNT, false)->mayReceiveAContactToAttachFrom(self::me()));
    }

    private static function me(): Prospector
    {
        return self::member(self::ME, self::ACCOUNT, true);
    }

    private static function member(string $id, string $accountId, bool $managesPersonalData): Prospector
    {
        return new Prospector(new MemberId($id), new AccountId($accountId), $managesPersonalData);
    }
}
