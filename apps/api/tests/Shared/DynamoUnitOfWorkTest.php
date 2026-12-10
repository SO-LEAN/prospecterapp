<?php

declare(strict_types=1);

namespace Tests\App\Shared;

use App\PersonalData\Persistence\DynamoPersonRepository;
use App\Shared\Persistence\ConditionFailed;
use App\Shared\Persistence\DynamoUnitOfWork;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Aws\DynamoDb\Exception\DynamoDbException;
use Prospecter\Core\PersonalData\Domain\Model\ContactCard;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\EmailAlreadyUsed;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * What a use case writes in the tables is sent in one TransactWriteItems at the outermost commit, all or nothing.
 */
class DynamoUnitOfWorkTest extends ApiTestCase
{
    private DynamoUnitOfWork $unitOfWork;
    private Table $table;

    protected function setUp(): void
    {
        parent::setUp();
        $this->unitOfWork = self::service(DynamoUnitOfWork::class);
        $table = self::tableOf('accounts');
        $this->assertInstanceOf(Table::class, $table);
        $this->table = $table;
    }

    public function testWithoutAUnitAWriteIsSentAtOnce(): void
    {
        $this->put('ada', 'Ada');

        $this->assertSame('Ada', $this->storedNameOf('ada'));
    }

    public function testANestedUnitWritesOnlyAtTheOutermostCommit(): void
    {
        $this->unitOfWork->begin();
        $this->unitOfWork->begin();
        $this->put('ada', 'Ada');
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();

        $this->assertNull($this->storedNameOf('ada'), 'the inner commit writes nothing');

        $this->unitOfWork->commit();
        $this->unitOfWork->discard();

        $this->assertSame('Ada', $this->storedNameOf('ada'));
    }

    public function testADiscardWithoutItsCommitThrowsTheWholeUnitAway(): void
    {
        $this->unitOfWork->begin();
        $this->put('ada', 'Ada');
        $this->unitOfWork->begin();
        $this->put('grace', 'Grace');
        $this->unitOfWork->discard();
        $this->unitOfWork->discard();

        $this->put('alan', 'Alan');

        $this->assertNull($this->storedNameOf('ada'));
        $this->assertNull($this->storedNameOf('grace'));
        $this->assertSame('Alan', $this->storedNameOf('alan'), 'once thrown away, no unit is open');
    }

    public function testAUnitDiscardedAtOneLevelWritesNothingOfWhatFollows(): void
    {
        $this->unitOfWork->begin();
        $this->unitOfWork->begin();
        $this->unitOfWork->discard();
        $this->put('ada', 'Ada');

        try {
            $this->unitOfWork->commit();
            $this->fail('A discarded unit was expected to be refused');
        } catch (\LogicException) {
            $this->unitOfWork->discard();
        }

        $this->assertNull($this->storedNameOf('ada'), 'the event bus still calls the other reactions');
    }

    public function testWhatFollowsTheCommitRunsOnceTheOutermostUnitIsWritten(): void
    {
        $seen = [];
        $this->unitOfWork->begin();
        $this->unitOfWork->begin();
        $this->put('ada', 'Ada');
        $this->unitOfWork->afterTheCommit(function () use (&$seen): void {
            $seen[] = $this->storedNameOf('ada');
        });
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();
        $this->unitOfWork->commit();

        $this->assertSame([], $seen, 'nothing follows before the outermost unit ends');

        $this->unitOfWork->discard();

        $this->assertSame(['Ada'], $seen);
    }

    public function testWhatFollowsTheCommitOfAUnitThrownAwayNeverRuns(): void
    {
        $ran = false;
        $this->unitOfWork->begin();
        $this->unitOfWork->begin();
        $this->unitOfWork->afterTheCommit(static function () use (&$ran): void {
            $ran = true;
        });
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();
        $this->unitOfWork->discard();
        $this->unitOfWork->begin();
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();

        $this->assertFalse($ran);
    }

    public function testWithoutAUnitWhatFollowsTheCommitRunsAtOnce(): void
    {
        $ran = false;

        $this->unitOfWork->afterTheCommit(static function () use (&$ran): void {
            $ran = true;
        });

        $this->assertTrue($ran);
    }

    public function testWhatFollowsTheCommitRunsOutsideAnyUnitAndWritesInItsOwn(): void
    {
        $seen = [];
        $this->unitOfWork->begin();
        $this->unitOfWork->afterTheCommit(function () use (&$seen): void {
            $this->unitOfWork->begin();
            $this->put('ada', 'Ada');
            $this->unitOfWork->commit();
            $this->unitOfWork->discard();
            $seen[] = $this->storedNameOf('ada');
        });
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();

        $this->assertSame(['Ada'], $seen);
    }

    public function testTwoWritesOfTheSameItemMakeOneTheLastWinning(): void
    {
        $this->unitOfWork->begin();
        $this->put('ada', 'Ada');
        $this->put('ada', 'Ada Lovelace');
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();

        $this->assertSame('Ada Lovelace', $this->storedNameOf('ada'));
    }

    public function testTwoAdditionsToAnItemInAUnitBothCount(): void
    {
        $this->add('figures', ['organizations' => 1]);
        $this->unitOfWork->begin();
        $this->add('figures', ['organizations' => 2, 'contacts' => 1]);
        $this->add('figures', ['organizations' => -1]);
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();

        $this->assertEquals(['organizations' => 2, 'contacts' => 1], $this->storedCountersOf('figures'));
    }

    public function testAnAdditionAboutToBeWrittenLeavesTheItemReadAsStored(): void
    {
        $this->add('figures', ['organizations' => 1]);
        $this->unitOfWork->begin();
        $this->add('figures', ['organizations' => 2]);

        $this->assertSame(1, $this->table->item('TEST#figures', 'TEST')['organizations'] ?? null);
        $this->assertSame([1], array_column($this->table->query('TEST#figures'), 'organizations'));

        $this->unitOfWork->discard();
    }

    public function testAPutReplacingAnotherAboutToBeWrittenKeepsTheConditionOnTheStoredItem(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#fact', 'SK' => 'TEST', 'revision' => 1])]);
        $this->unitOfWork->begin();
        $this->table->transact([$this->table->replacing(['PK' => 'TEST#fact', 'SK' => 'TEST', 'revision' => 2], 'revision = :revision', [':revision' => 1])]);
        $this->table->transact([$this->table->replacing(['PK' => 'TEST#fact', 'SK' => 'TEST', 'revision' => 3], 'revision = :revision', [':revision' => 2])]);
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();

        $this->assertSame(3, $this->asAnotherRequest($this->table)->item('TEST#fact', 'TEST')['revision'] ?? null);
    }

    public function testAPutWhoseStoredItemChangedMeanwhileIsCancelled(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#fact', 'SK' => 'TEST', 'revision' => 1])]);
        $this->unitOfWork->begin();
        $this->table->transact([$this->table->replacing(['PK' => 'TEST#fact', 'SK' => 'TEST', 'revision' => 2], 'revision = :revision', [':revision' => 1])]);
        $this->asAnotherRequest($this->table)->transact([$this->table->putting(['PK' => 'TEST#fact', 'SK' => 'TEST', 'revision' => 5])]);

        try {
            $this->unitOfWork->commit();
            $this->fail('The put was expected to be cancelled');
        } catch (ConditionFailed) {
            $this->unitOfWork->discard();
        }

        $this->assertSame(5, $this->asAnotherRequest($this->table)->item('TEST#fact', 'TEST')['revision'] ?? null);
    }

    public function testARevisionOfAnItemChangedSinceTheUnitReadItIsCancelled(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1])]);
        $this->unitOfWork->begin();
        $this->table->item('TEST#ada', 'TEST');
        $this->asAnotherRequest($this->table)->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 2])]);
        $this->table->transact([$this->table->revising(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 2, 'name' => 'Ada'])]);

        try {
            $this->unitOfWork->commit();
            $this->fail('The revision was expected to be cancelled');
        } catch (ConditionFailed) {
            $this->unitOfWork->discard();
        }

        $this->assertNull($this->storedNameOf('ada'), 'the other request is not overwritten');
    }

    public function testARevisionOfAnItemAtRevisionZeroChangedSinceTheUnitReadItIsCancelled(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 0])]);
        $this->assertRevisionCancelledOnceAnotherRequestChangedIt();
    }

    public function testARevisionOfAnItemWrittenBeforeTheRevisionsAndChangedSinceTheUnitReadItIsCancelled(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST'])]);
        $this->assertRevisionCancelledOnceAnotherRequestChangedIt();
    }

    private function assertRevisionCancelledOnceAnotherRequestChangedIt(): void
    {
        $this->unitOfWork->begin();
        $this->table->item('TEST#ada', 'TEST');
        $this->asAnotherRequest($this->table)->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1])]);
        $this->table->transact([$this->table->revising(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1, 'name' => 'Ada'])]);

        try {
            $this->unitOfWork->commit();
            $this->fail('The revision was expected to be cancelled');
        } catch (ConditionFailed) {
            $this->unitOfWork->discard();
        }

        $this->assertNull($this->storedNameOf('ada'), 'the other request is not overwritten');
    }

    public function testARevisionCancelledGivesTheRevisionItHeldToAndTheItemStored(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1])]);
        $this->unitOfWork->begin();
        $this->table->item('TEST#ada', 'TEST');
        $this->asAnotherRequest($this->table)->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 2])]);
        $revision = $this->table->revising(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 2, 'name' => 'Ada']);
        $this->table->transact([$revision]);

        try {
            $this->unitOfWork->commit();
            $this->fail('The revision was expected to be cancelled');
        } catch (ConditionFailed $conflict) {
            $this->unitOfWork->discard();
            $this->assertSame(1, $revision->lock?->revision);
            $this->assertSame(['N' => '2'], ConditionFailed::storedItemsIn(Typed::object($conflict->getPrevious(), DynamoDbException::class))[0]['revision'] ?? null);
        }
    }

    public function testARevisionOfAnItemCreatedSinceTheUnitReadItAbsentIsCancelled(): void
    {
        $this->unitOfWork->begin();
        $this->table->item('TEST#ada', 'TEST');
        $this->asAnotherRequest($this->table)->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1])]);
        $this->table->transact([$this->table->revising(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1, 'name' => 'Ada'])]);

        $this->expectException(ConditionFailed::class);

        try {
            $this->unitOfWork->commit();
        } finally {
            $this->unitOfWork->discard();
        }
    }

    public function testADeleteOfAnItemChangedSinceTheUnitReadItIsCancelled(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1])]);
        $this->unitOfWork->begin();
        $this->table->item('TEST#ada', 'TEST');
        $this->asAnotherRequest($this->table)->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 2, 'name' => 'Ada'])]);
        $delete = $this->table->deletingRevised('TEST#ada', 'TEST');
        $this->table->transact([$delete]);

        try {
            $this->unitOfWork->commit();
            $this->fail('The delete was expected to be cancelled');
        } catch (ConditionFailed $conflict) {
            $this->unitOfWork->discard();
            $this->assertSame(1, $delete->lock?->revision);
            $this->assertSame(['N' => '2'], ConditionFailed::storedItemsIn(Typed::object($conflict->getPrevious(), DynamoDbException::class))[0]['revision'] ?? null);
        }

        $this->assertSame('Ada', $this->storedNameOf('ada'));
    }

    public function testARevisionOfAnItemReadAmongOthersAndChangedSinceIsCancelled(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1])]);
        $this->unitOfWork->begin();
        $this->table->items([['TEST#ada', 'TEST'], ['TEST#grace', 'TEST']]);
        $this->asAnotherRequest($this->table)->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 2])]);
        $this->table->item('TEST#ada', 'TEST');
        $this->table->transact([$this->table->revising(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 3, 'name' => 'Ada'])]);

        try {
            $this->unitOfWork->commit();
            $this->fail('The revision was expected to be cancelled');
        } catch (ConditionFailed) {
            $this->unitOfWork->discard();
        }

        $this->assertNull($this->storedNameOf('ada'));
    }

    public function testWithoutAUnitARevisionHoldsToNoRead(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1])]);
        $this->table->item('TEST#ada', 'TEST');
        $this->asAnotherRequest($this->table)->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 2])]);

        $this->table->transact([$this->table->revising(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 3, 'name' => 'Ada'])]);

        $this->assertSame('Ada', $this->storedNameOf('ada'));
    }

    public function testAnItemWrittenBeforeTheRevisionsIsRevisedWhileUnchanged(): void
    {
        $this->put('ada', 'Ada');
        $this->unitOfWork->begin();
        $this->table->item('TEST#ada', 'TEST');
        $this->table->transact([$this->table->revising(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1, 'name' => 'Ada Lovelace'])]);
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();

        $this->assertSame('Ada Lovelace', $this->storedNameOf('ada'));
    }

    public function testAnItemWhoseKeysWereWrittenAgainAtRevisionZeroIsRevisedWhileUnchanged(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 0, 'name' => 'Ada'])]);
        $this->unitOfWork->begin();
        $this->table->item('TEST#ada', 'TEST');
        $this->table->transact([$this->table->revising(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1, 'name' => 'Ada Lovelace'])]);
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();

        $this->assertSame('Ada Lovelace', $this->storedNameOf('ada'));
    }

    public function testTheNextUnitLocksTheRevisionItReadsAgain(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1])]);
        $this->unitOfWork->begin();
        $this->table->item('TEST#ada', 'TEST');
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();
        $this->asAnotherRequest($this->table)->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 2])]);

        $this->unitOfWork->begin();
        $this->table->item('TEST#ada', 'TEST');
        $this->table->transact([$this->table->revising(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 3, 'name' => 'Ada'])]);
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();

        $this->assertSame('Ada', $this->storedNameOf('ada'));
    }

    public function testARevisionHeldToTheRevisionTheClientReadIsCancelledOnceChangedSinceThoughTheUnitReadItAsStored(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 2])]);
        $this->unitOfWork->holdTo($this->table->readAt('TEST#ada', 'TEST', 1));
        $this->unitOfWork->begin();
        $this->table->item('TEST#ada', 'TEST');
        $this->table->transact([$this->table->revising(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 3, 'name' => 'Ada'])]);

        try {
            $this->unitOfWork->commit();
            $this->fail('The revision was expected to be cancelled');
        } catch (ConditionFailed) {
            $this->unitOfWork->discard();
        }

        $this->assertNull($this->storedNameOf('ada'), 'the change the client did not read is not overwritten');
    }

    public function testAnItemWrittenBeforeTheRevisionsReadSoByTheClientIsRevisedWhileUnchanged(): void
    {
        $this->put('ada', 'Ada');
        $this->unitOfWork->holdTo($this->table->readAt('TEST#ada', 'TEST', 0));
        $this->unitOfWork->begin();
        $this->table->item('TEST#ada', 'TEST');
        $this->table->transact([$this->table->revising(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 1, 'name' => 'Ada Lovelace'])]);
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();
        $this->unitOfWork->release();

        $this->assertSame('Ada Lovelace', $this->storedNameOf('ada'));
    }

    public function testOnceReleasedTheRevisionTheClientReadHoldsNoMore(): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 2])]);
        $this->unitOfWork->holdTo($this->table->readAt('TEST#ada', 'TEST', 1));
        $this->unitOfWork->release();
        $this->unitOfWork->begin();
        $this->table->item('TEST#ada', 'TEST');
        $this->table->transact([$this->table->revising(['PK' => 'TEST#ada', 'SK' => 'TEST', 'revision' => 3, 'name' => 'Ada'])]);
        $this->unitOfWork->commit();
        $this->unitOfWork->discard();

        $this->assertSame('Ada', $this->storedNameOf('ada'));
    }

    public function testMoreThanAHundredWritesAreRefusedBeforeAnyIsSent(): void
    {
        $this->unitOfWork->begin();

        foreach (range(0, 100) as $number) {
            $this->put('member-'.$number, 'Member '.$number);
        }

        try {
            $this->unitOfWork->commit();
            $this->fail('The unit was expected to be refused');
        } catch (\LogicException) {
            $this->unitOfWork->discard();
        }

        $this->assertNull($this->storedNameOf('member-0'));
    }

    public function testAReadByKeySeesWhatTheUnitIsAboutToWrite(): void
    {
        $this->put('grace', 'Grace');
        $this->unitOfWork->begin();
        $this->put('ada', 'Ada');
        $this->table->transact([$this->table->deleting('TEST#grace', 'TEST')]);

        $this->assertSame('Ada', $this->readNameOf('ada'));
        $this->assertNull($this->readNameOf('grace'), 'a delete about to be written reads as an absence');
        $this->assertSame(['Ada'], array_column($this->table->items([['TEST#ada', 'TEST'], ['TEST#grace', 'TEST']]), 'name'));

        $this->unitOfWork->discard();
        $this->assertSame('Grace', $this->storedNameOf('grace'));
    }

    public function testTheQueryOfAPartitionSeesWhatTheUnitIsAboutToWrite(): void
    {
        $this->link('ada', 'GROUP#analysts');
        $this->link('grace', 'GROUP#analysts');
        $this->unitOfWork->begin();
        $this->table->transact([$this->table->deleting('LINK#grace', 'GROUP#analysts')]);
        $this->link('alan', 'GROUP#analysts');

        $this->assertSame(['alan', 'ada'], array_column($this->table->query('GROUP#analysts', Table::BY_GSI1), 'name'));
        $this->assertSame(['ada'], array_column($this->table->query('GROUP#analysts', Table::BY_GSI1, before: 'alan'), 'name'));
        $this->assertSame(['alan'], array_column($this->table->query('GROUP#analysts', Table::BY_GSI1, limit: 1), 'name'));

        $this->unitOfWork->discard();
    }

    public function testARefusalDetectedAtTheCommitIsTheOneItsWriteCarriesNothingWritten(): void
    {
        $persons = self::service(DynamoPersonRepository::class);
        $account = new AccountId(self::newIdentity());
        $ada = $this->personWithTheEmail($account, 'ada@solean-it.io');
        $this->unitOfWork->begin();
        $persons->save($ada);
        $this->anotherRequestSaves($this->personWithTheEmail($account, 'ada@solean-it.io'));

        try {
            $this->unitOfWork->commit();
            $this->fail('The email was expected to be refused');
        } catch (EmailAlreadyUsed $refusal) {
            $this->assertInstanceOf(ConditionFailed::class, $refusal->getPrevious(), 'the cancellation is its cause');
            $this->unitOfWork->discard();
        }

        $this->assertSame([], $persons->ofIds([$ada->id()]));
    }

    private function put(string $id, string $name): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'TEST#'.$id, 'SK' => 'TEST', 'name' => $name])]);
    }

    /**
     * @param non-empty-array<string, int> $increments
     */
    private function add(string $id, array $increments): void
    {
        $this->table->transact([$this->table->adding('TEST#'.$id, 'TEST', $increments)]);
    }

    /**
     * @return array<string, mixed> the counters of the item as another request reads them
     */
    private function storedCountersOf(string $id): array
    {
        return array_diff_key($this->asAnotherRequest($this->table)->item('TEST#'.$id, 'TEST') ?? [], ['PK' => true, 'SK' => true]);
    }

    private function link(string $id, string $group): void
    {
        $this->table->transact([$this->table->putting(['PK' => 'LINK#'.$id, 'SK' => $group, 'GSI1PK' => $group, 'GSI1SK' => $id, 'name' => $id])]);
    }

    private function readNameOf(string $id): ?string
    {
        return Typed::stringOrNull($this->table->item('TEST#'.$id, 'TEST')['name'] ?? null);
    }

    /**
     * The name as another request reads it, in the table.
     */
    private function storedNameOf(string $id): ?string
    {
        return Typed::stringOrNull($this->asAnotherRequest($this->table)->item('TEST#'.$id, 'TEST')['name'] ?? null);
    }

    /**
     * The same email taken meanwhile by another request.
     */
    private function anotherRequestSaves(Person $person): void
    {
        $table = self::tableOf('personal_data');
        $this->assertInstanceOf(Table::class, $table);
        new DynamoPersonRepository($this->asAnotherRequest($table))->save($person);
    }

    private function personWithTheEmail(AccountId $account, string $email): Person
    {
        return Person::collect(new Gesture($account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new PersonId(self::newIdentity()), Purpose::Prospecting, new ContactCard(contactDetails: new ContactDetails(new Email($email))));
    }
}
