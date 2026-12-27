<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Policy\TransferToDoOfTransferredContactPolicy;
use Prospecter\Core\Prospecting\Application\ToDo\TransferToDo\TransferToDo;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachTransferred;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryToDoListRetriever;
use Tests\Core\Double\InMemoryToDoRepository;

class TransferToDoOfTransferredContactPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string CONTACT = '01960000-0000-7000-8000-000000000003';
    private const string COLLEAGUE = '01960000-0000-7000-8000-000000000004';
    private const string PROPOSAL = '01960000-0000-7000-8000-000000000005';
    private const string CALL_BACK = '01960000-0000-7000-8000-000000000006';
    private const string ANOTHER_CONTACT = '01960000-0000-7000-8000-000000000007';
    private const string AT = '2026-11-25 09:00 UTC';

    private InMemoryDatabase $database;

    protected function setUp(): void
    {
        $this->database = new InMemoryDatabase();
    }

    public function testEachToDoOfATransferredContactIsTransferredByItsOwnCommand(): void
    {
        $toDos = new InMemoryToDoRepository($this->database);
        $toDos->save(NotedToDo::with(self::PROPOSAL, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER));
        $toDos->save(NotedToDo::with(self::CALL_BACK, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER));
        $toDos->save(NotedToDo::with(self::ANOTHER_CONTACT, new ContactId(self::ANOTHER_CONTACT), self::ACCOUNT, self::MEMBER));

        $this->assertEquals([
            self::PROPOSAL => $this->transferring(self::PROPOSAL),
            self::CALL_BACK => $this->transferring(self::CALL_BACK),
        ], $this->policy()($this->contactTransferred()));
    }

    public function testAContactWithoutToDoSendsNothing(): void
    {
        $this->assertSame([], $this->policy()($this->contactTransferred()));
    }

    private function policy(): TransferToDoOfTransferredContactPolicy
    {
        return new TransferToDoOfTransferredContactPolicy(new InMemoryToDoListRetriever($this->database));
    }

    private function contactTransferred(): ContactToAttachTransferred
    {
        return new ContactToAttachTransferred(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ContactId(self::CONTACT), new MemberId(self::COLLEAGUE), new \DateTimeImmutable(self::AT));
    }

    private function transferring(string $toDo): TransferToDo
    {
        return new TransferToDo(
            accountId: self::ACCOUNT,
            memberId: self::MEMBER,
            colleagueId: self::COLLEAGUE,
            toDoId: $toDo,
            executedAt: new \DateTimeImmutable(self::AT),
        );
    }
}
