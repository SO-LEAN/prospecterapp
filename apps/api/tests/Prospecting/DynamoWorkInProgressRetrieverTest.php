<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Agenda\WorkInProgress;
use Prospecter\Core\Prospecting\Application\Port\WorkInProgressRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Due;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Task;
use Prospecter\Core\Prospecting\Domain\Model\ToDo;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\Prospecting\Domain\Repository\ToDoRepository;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * What a member still has in progress, counted from their planned exchanges and their to-dos in the table.
 */
class DynamoWorkInProgressRetrieverTest extends ApiTestCase
{
    private const string NOW = '2026-11-23 10:00 UTC';

    private MemberId $member;
    private AccountId $accountId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->member = new MemberId(self::newIdentity());
        $this->accountId = new AccountId(self::newIdentity());
    }

    public function testCountsTheExchangesStillPlannedFromTheMomentAndTheToDosNotDone(): void
    {
        $this->planned('2026-11-23 09:00 UTC');
        $this->planned('2026-11-23 10:00 UTC');
        $this->planned('2026-11-24 08:00 UTC');
        $this->noted();
        $done = $this->noted();
        $done->tickOff($this->member, new \DateTimeImmutable(self::NOW));
        self::service(ToDoRepository::class)->save($done);

        $this->assertEquals(new WorkInProgress(upcomingExchanges: 2, openToDos: 1), $this->workInProgress());
    }

    public function testAnotherAccountsExchangesAndToDosAreNotCounted(): void
    {
        $this->accountId = new AccountId(self::newIdentity());
        $this->planned('2026-11-24 08:00 UTC');
        $this->noted();
        $this->accountId = new AccountId(self::newIdentity());

        $this->assertEquals(new WorkInProgress(upcomingExchanges: 0, openToDos: 0), $this->workInProgress());
    }

    private function workInProgress(): WorkInProgress
    {
        return self::service(WorkInProgressRetriever::class)->of($this->accountId, $this->member, new \DateTimeImmutable(self::NOW));
    }

    private function planned(string $at): void
    {
        $facts = ExchangeFacts::planned(Channel::Meeting, new \DateTimeImmutable($at), Duration::inMinutes(30), null);
        self::service(ExchangeRepository::class)->save(Exchange::planned($this->gesture(), new ExchangeId(self::newIdentity()), $this->correspondent(), $facts));
    }

    private function noted(): ToDo
    {
        $toDo = ToDo::noted($this->gesture(), new ToDoId(self::newIdentity()), $this->correspondent(), new Task('Rappeler', new Due('2026-11-25')));
        self::service(ToDoRepository::class)->save($toDo);

        return $toDo;
    }

    private function gesture(): Gesture
    {
        return new Gesture($this->accountId, $this->member, new \DateTimeImmutable('2026-11-20 10:00 UTC'));
    }

    private function correspondent(): ContactCorrespondent
    {
        return new ContactCorrespondent(new ContactId(self::newIdentity()), [new OrganizationId(self::newIdentity())]);
    }
}
