<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Contract\Event\MemberRemoved;
use Prospecter\Core\Prospecting\Application\Contact\HandOverContactToAttach\HandOverContactToAttach;
use Prospecter\Core\Prospecting\Application\Policy\HandOverContactsOfRemovedMemberPolicy;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactToAttach;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\InMemoryContactsToAttachRetriever;
use Tests\Core\Double\InMemoryContactToAttachRepository;
use Tests\Core\Double\InMemoryDatabase;

class HandOverContactsOfRemovedMemberPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string REMOVED = '01960000-0000-7000-8000-000000000002';
    private const string ADMINISTRATOR = '01960000-0000-7000-8000-000000000003';
    private const string ADA = '01960000-0000-7000-8000-000000000004';
    private const string GRACE = '01960000-0000-7000-8000-000000000005';
    private const string ANOTHER_MEMBER = '01960000-0000-7000-8000-000000000006';
    private const string ALAN = '01960000-0000-7000-8000-000000000007';
    private const string AT = '2026-11-25 09:00 UTC';

    private InMemoryDatabase $database;

    protected function setUp(): void
    {
        $this->database = new InMemoryDatabase();
    }

    public function testEachContactToAttachTheRemovedMemberHeldGoesToTheAdministratorByItsOwnCommand(): void
    {
        $this->met(self::ADA, by: self::REMOVED);
        $this->met(self::GRACE, by: self::REMOVED);
        $this->met(self::ALAN, by: self::ANOTHER_MEMBER);

        $this->assertEquals([
            self::ADA => new HandOverContactToAttach(self::ADA, self::REMOVED, self::ADMINISTRATOR, new \DateTimeImmutable(self::AT)),
            self::GRACE => new HandOverContactToAttach(self::GRACE, self::REMOVED, self::ADMINISTRATOR, new \DateTimeImmutable(self::AT)),
        ], $this->policy()($this->memberRemoved()));
    }

    public function testAMemberWithoutContactToAttachSendsNothing(): void
    {
        $this->assertSame([], $this->policy()($this->memberRemoved()));
    }

    private function met(string $contact, string $by): void
    {
        new InMemoryContactToAttachRepository($this->database)->save(ContactToAttach::metBy(new Prospector(new MemberId($by), new AccountId(self::ACCOUNT), managesPersonalData: true), new ContactId($contact), new \DateTimeImmutable('2026-11-20 14:00 UTC'), new \DateTimeImmutable(self::AT)));
    }

    private function policy(): HandOverContactsOfRemovedMemberPolicy
    {
        return new HandOverContactsOfRemovedMemberPolicy(new InMemoryContactsToAttachRetriever($this->database));
    }

    private function memberRemoved(): MemberRemoved
    {
        return new MemberRemoved(self::ACCOUNT, self::ADMINISTRATOR, self::REMOVED, new \DateTimeImmutable(self::AT));
    }
}
