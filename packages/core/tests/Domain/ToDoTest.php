<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Event\ToDoErased;
use Prospecter\Core\Prospecting\Domain\Event\ToDoKeptFor;
use Prospecter\Core\Prospecting\Domain\Event\ToDoLeftWithoutOrganization;
use Prospecter\Core\Prospecting\Domain\Event\ToDoNoLongerKeptFor;
use Prospecter\Core\Prospecting\Domain\Event\ToDoNoted;
use Prospecter\Core\Prospecting\Domain\Event\ToDoRevised;
use Prospecter\Core\Prospecting\Domain\Event\ToDoTickedOff;
use Prospecter\Core\Prospecting\Domain\Event\ToDoTransferred;
use Prospecter\Core\Prospecting\Domain\Event\ToDoUnticked;
use Prospecter\Core\Prospecting\Domain\Exception\ToDoWithoutText;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Due;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Task;
use Prospecter\Core\Prospecting\Domain\Model\ToDo;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\Prospecting\Domain\Model\ToDoIntent;
use Prospecter\Core\Prospecting\Domain\Rule\ToDoPossibilities;
use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\StateOf;

/**
 * A to-do refuses each intention exactly when its state does not offer it. Each intention records its event.
 */
final class ToDoTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string ME = '0190a1c0-0000-7000-8000-000000000002';
    private const string TO_DO = '0190a1c0-0000-7000-8000-000000000003';
    private const string CONTACT = '0190a1c0-0000-7000-8000-000000000004';
    private const string ACME = '0190a1c0-0000-7000-8000-000000000005';
    private const string GROUP = '0190a1c0-0000-7000-8000-000000000006';
    private const string COLLEAGUE = '0190a1c0-0000-7000-8000-000000000007';
    private const string NOW = '2026-11-13 10:00';

    public function testNotingRecordsIt(): void
    {
        $this->assertEquals([new ToDoNoted(new AccountId(self::ACCOUNT), new MemberId(self::ME), new ToDoId(self::TO_DO), $this->now())], $this->noted()->releaseEvents());
    }

    public function testItsTextIsWhatIsSaid(): void
    {
        $this->assertSame('Envoyer mon CV', StateOf::the($this->noted(text: '  Envoyer mon CV '))->string('text'));
    }

    public function testItIsNeverNotedWithoutAText(): void
    {
        $this->expectExceptionObject(ToDoWithoutText::because('A to-do needs a text', 'text'));

        $this->noted(text: ' ');
    }

    #[DataProvider('intents')]
    public function testAnIntentIsRefusedExactlyWhenItsStateDoesNotOfferIt(ToDoIntent $intent, bool $done): void
    {
        $toDo = $done ? $this->done() : $this->noted();
        $toDo->releaseEvents();

        if (!in_array($intent, ToDoPossibilities::given($done), true)) {
            $this->expectException(NotPossibleInItsState::class);
        }

        $this->carryOut($intent, $toDo);

        $this->assertCount(1, $toDo->releaseEvents());
    }

    /**
     * @return iterable<string, array{ToDoIntent, bool}>
     */
    public static function intents(): iterable
    {
        foreach (ToDoIntent::cases() as $intent) {
            yield $intent->name.' to do' => [$intent, false];
            yield $intent->name.' done' => [$intent, true];
        }
    }

    public function testATickedOffToDoIsDoneAtThatMoment(): void
    {
        $this->assertEquals([new ToDoTickedOff(new AccountId(self::ACCOUNT), new MemberId(self::ME), new ToDoId(self::TO_DO), $this->now())], $this->done()->releaseEvents());
        $this->assertEquals($this->now(), StateOf::the($this->done())->objectOrNull('doneAt', \DateTimeImmutable::class));
    }

    public function testAnUntickedToDoIsToDoAgain(): void
    {
        $toDo = $this->done();
        $toDo->untick(new MemberId(self::ME), $this->now());

        $this->assertNull(StateOf::the($toDo)->objectOrNull('doneAt', \DateTimeImmutable::class));
        $this->assertContainsOnlyInstancesOf(ToDoUnticked::class, array_slice($toDo->releaseEvents(), -1));
    }

    public function testRevisingChangesItsTextAndWhenItIsDue(): void
    {
        $toDo = $this->noted();
        $toDo->revise('Relancer pour le devis', new Due('2026-11-20', '09:00'), new MemberId(self::ME), $this->now());

        $this->assertEquals(['Relancer pour le devis', new Due('2026-11-20', '09:00')], [StateOf::the($toDo)->string('text'), StateOf::the($toDo)->object('due', Due::class)]);
        $this->assertContainsOnlyInstancesOf(ToDoRevised::class, array_slice($toDo->releaseEvents(), -1));
    }

    public function testARevisedToDoKeepsAText(): void
    {
        $this->expectException(ToDoWithoutText::class);

        $this->noted()->revise('', new Due('2026-11-20'), new MemberId(self::ME), $this->now());
    }

    public function testStillKeptForAnotherOrganizationItStays(): void
    {
        $toDo = $this->noted();
        $toDo->releaseEvents();
        $toDo->stopKeepingFor(new OrganizationId(self::ACME), new MemberId(self::ME), $this->now());

        $this->assertTrue($toDo->isKeptForAnOrganization());
        $this->assertEquals([new ToDoNoLongerKeptFor(new AccountId(self::ACCOUNT), new MemberId(self::ME), new ToDoId(self::TO_DO), new OrganizationId(self::ACME), $this->now())], $toDo->releaseEvents());
    }

    public function testAnOrganizationThatNoLongerKeepsItChangesNothing(): void
    {
        $toDo = $this->noted();
        $toDo->stopKeepingFor(new OrganizationId(self::ACME), new MemberId(self::ME), $this->now());
        $toDo->releaseEvents();

        $toDo->stopKeepingFor(new OrganizationId(self::ACME), new MemberId(self::ME), $this->now());

        $this->assertEquals([new OrganizationId(self::GROUP)], StateOf::the($toDo)->listOf('keptFor', OrganizationId::class));
        $this->assertSame([], $toDo->releaseEvents());
    }

    public function testItsContactToAttachAttachedItIsKeptForTheirOrganization(): void
    {
        $toDo = ToDo::noted(new Gesture(new AccountId(self::ACCOUNT), new MemberId(self::ME), $this->now()), new ToDoId(self::TO_DO), new ContactCorrespondent(new ContactId(self::CONTACT), []), new Task('Envoyer mon CV', new Due('2026-11-20')));
        $toDo->releaseEvents();

        $toDo->keepFor(new OrganizationId(self::ACME), new MemberId(self::ME), $this->now());

        $this->assertTrue($toDo->isKeptForAnOrganization());
        $this->assertEquals([new ToDoKeptFor(new AccountId(self::ACCOUNT), new MemberId(self::ME), new ToDoId(self::TO_DO), new OrganizationId(self::ACME), $this->now())], $toDo->releaseEvents());
    }

    public function testKeptForNoOrganizationItMustNotStay(): void
    {
        $toDo = $this->noted();
        $toDo->stopKeepingFor(new OrganizationId(self::ACME), new MemberId(self::ME), $this->now());
        $toDo->releaseEvents();
        $toDo->stopKeepingFor(new OrganizationId(self::GROUP), new MemberId(self::ME), $this->now());

        $this->assertFalse($toDo->isKeptForAnOrganization());
        $this->assertInstanceOf(ToDoLeftWithoutOrganization::class, array_last($toDo->releaseEvents()));
    }

    public function testErasingRecordsItWithTheOrganizationsKeepingIt(): void
    {
        $toDo = $this->noted();
        $toDo->releaseEvents();
        $toDo->erase(new MemberId(self::ME), $this->now());

        $this->assertEquals([new ToDoErased(new AccountId(self::ACCOUNT), new MemberId(self::ME), new ToDoId(self::TO_DO), $this->now(), [new OrganizationId(self::ACME), new OrganizationId(self::GROUP)])], $toDo->releaseEvents());
    }

    public function testStillToDoItPassesToTheColleagueItsContactIsTransferredTo(): void
    {
        $toDo = $this->noted();
        $toDo->releaseEvents();

        $toDo->transferTo(new MemberId(self::COLLEAGUE), new MemberId(self::ME), $this->now());

        $this->assertEquals([new ToDoTransferred(new AccountId(self::ACCOUNT), new MemberId(self::ME), new ToDoId(self::TO_DO), new MemberId(self::COLLEAGUE), $this->now())], $toDo->releaseEvents());
        $this->assertSame(self::COLLEAGUE, StateOf::the($toDo)->object('holder', MemberId::class)->value);
    }

    public function testDoneItStaysWithItsHolder(): void
    {
        $toDo = $this->done();
        $toDo->releaseEvents();

        $toDo->transferTo(new MemberId(self::COLLEAGUE), new MemberId(self::ME), $this->now());

        $this->assertSame([], $toDo->releaseEvents());
        $this->assertSame(self::ME, StateOf::the($toDo)->object('holder', MemberId::class)->value);
    }

    public function testHeldByAnotherMemberItStaysTheirs(): void
    {
        $toDo = $this->noted();
        $toDo->releaseEvents();

        $toDo->transferTo(new MemberId(self::COLLEAGUE), new MemberId(self::COLLEAGUE), $this->now());

        $this->assertSame([], $toDo->releaseEvents());
        $this->assertSame(self::ME, StateOf::the($toDo)->object('holder', MemberId::class)->value);
    }

    private function carryOut(ToDoIntent $intent, ToDo $toDo): void
    {
        $me = new MemberId(self::ME);

        match ($intent) {
            ToDoIntent::ReviseToDo => $toDo->revise('Relancer pour le devis', new Due('2026-11-20'), $me, $this->now()),
            ToDoIntent::TickOffToDo => $toDo->tickOff($me, $this->now()),
            ToDoIntent::UntickToDo => $toDo->untick($me, $this->now()),
            ToDoIntent::EraseToDo => $toDo->erase($me, $this->now()),
        };
    }

    private function noted(string $text = 'Envoyer mon CV'): ToDo
    {
        return ToDo::noted(new Gesture(new AccountId(self::ACCOUNT), new MemberId(self::ME), $this->now()), new ToDoId(self::TO_DO), new ContactCorrespondent(new ContactId(self::CONTACT), [new OrganizationId(self::ACME), new OrganizationId(self::GROUP)]), new Task($text, new Due('2026-11-14')));
    }

    private function done(): ToDo
    {
        $toDo = $this->noted();
        $toDo->releaseEvents();
        $toDo->tickOff(new MemberId(self::ME), $this->now());

        return $toDo;
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::NOW);
    }
}
