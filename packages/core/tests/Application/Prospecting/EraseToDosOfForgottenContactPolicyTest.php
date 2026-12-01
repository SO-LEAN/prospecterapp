<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Prospecting\Application\Policy\EraseToDosOfForgottenContactPolicy;
use Prospecter\Core\Prospecting\Application\ToDo\EraseToDosOfForgottenContact\EraseToDosOfForgottenContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryToDoListRetriever;
use Tests\Core\Double\InMemoryToDoRepository;

class EraseToDosOfForgottenContactPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string CONTACT = '01960000-0000-7000-8000-000000000003';
    private const string PROPOSAL = '01960000-0000-7000-8000-000000000004';
    private const string CALL_BACK = '01960000-0000-7000-8000-000000000005';
    private const string ANOTHER_CONTACT = '01960000-0000-7000-8000-000000000006';
    private const string AT = '2026-11-25 09:00 UTC';

    private InMemoryDatabase $database;

    protected function setUp(): void
    {
        $this->database = new InMemoryDatabase();
    }

    public function testEachToDoOfAForgottenContactIsErasedByItsOwnCommand(): void
    {
        $toDos = new InMemoryToDoRepository($this->database);
        $toDos->save(NotedToDo::with(self::PROPOSAL, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER));
        $toDos->save(NotedToDo::with(self::CALL_BACK, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER));
        $toDos->save(NotedToDo::with(self::ANOTHER_CONTACT, new ContactId(self::ANOTHER_CONTACT), self::ACCOUNT, self::MEMBER));

        $this->assertEquals([
            self::PROPOSAL => $this->erasing(self::PROPOSAL),
            self::CALL_BACK => $this->erasing(self::CALL_BACK),
        ], $this->policy()($this->contactForgotten()));
    }

    public function testAContactWithoutToDoSendsNothing(): void
    {
        $this->assertSame([], $this->policy()($this->contactForgotten()));
    }

    private function policy(): EraseToDosOfForgottenContactPolicy
    {
        return new EraseToDosOfForgottenContactPolicy(new InMemoryToDoListRetriever($this->database));
    }

    private function contactForgotten(): ContactForgotten
    {
        return new ContactForgotten(self::ACCOUNT, self::MEMBER, self::CONTACT, new \DateTimeImmutable(self::AT));
    }

    private function erasing(string $toDo): EraseToDosOfForgottenContact
    {
        return new EraseToDosOfForgottenContact(
            accountId: self::ACCOUNT,
            memberId: self::MEMBER,
            toDoId: $toDo,
            executedAt: new \DateTimeImmutable(self::AT),
        );
    }
}
