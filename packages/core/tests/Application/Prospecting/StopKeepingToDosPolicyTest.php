<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Policy\StopKeepingToDosPolicy;
use Prospecter\Core\Prospecting\Application\ToDo\StopKeepingToDos\StopKeepingToDos;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStopped;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryToDoListRetriever;
use Tests\Core\Double\InMemoryToDoRepository;

class StopKeepingToDosPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string SUBJECT = '01960000-0000-7000-8000-000000000003';
    private const string CONTACT = '01960000-0000-7000-8000-000000000004';
    private const string PROPOSAL = '01960000-0000-7000-8000-000000000005';
    private const string CALL_BACK = '01960000-0000-7000-8000-000000000006';
    private const string ELSEWHERE = '01960000-0000-7000-8000-000000000007';
    private const string ANOTHER_ORGANIZATION = '01960000-0000-7000-8000-000000000008';
    private const string AT = '2026-11-25 09:00 UTC';

    private InMemoryDatabase $database;

    protected function setUp(): void
    {
        $this->database = new InMemoryDatabase();
    }

    public function testAnOrganizationNoLongerProspectedStopsKeepingEachOfItsToDosByItsOwnCommand(): void
    {
        $toDos = new InMemoryToDoRepository($this->database);
        $toDos->save(NotedToDo::with(self::PROPOSAL, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER, [self::SUBJECT]));
        $toDos->save(NotedToDo::with(self::CALL_BACK, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER, [self::SUBJECT, self::ANOTHER_ORGANIZATION]));
        $toDos->save(NotedToDo::with(self::ELSEWHERE, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER, [self::ANOTHER_ORGANIZATION]));

        $this->assertEquals([
            self::PROPOSAL => $this->stoppingToKeep(self::PROPOSAL),
            self::CALL_BACK => $this->stoppingToKeep(self::CALL_BACK),
        ], $this->policy()($this->prospectingStopped()));
    }

    public function testAnOrganizationWithoutToDoSendsNothing(): void
    {
        $this->assertSame([], $this->policy()($this->prospectingStopped()));
    }

    private function policy(): StopKeepingToDosPolicy
    {
        return new StopKeepingToDosPolicy(new InMemoryToDoListRetriever($this->database));
    }

    private function prospectingStopped(): ProspectingStopped
    {
        return new ProspectingStopped(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new OrganizationId(self::SUBJECT), new \DateTimeImmutable(self::AT));
    }

    private function stoppingToKeep(string $toDo): StopKeepingToDos
    {
        return new StopKeepingToDos(
            memberId: self::MEMBER,
            organizationId: self::SUBJECT,
            toDoId: $toDo,
            executedAt: new \DateTimeImmutable(self::AT),
        );
    }
}
