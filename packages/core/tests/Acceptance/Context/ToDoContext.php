<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Prospecting\Application\ToDo\EraseToDo\EraseToDo;
use Prospecter\Core\Prospecting\Application\ToDo\EraseToDoOfForgottenContact\EraseToDoOfForgottenContact;
use Prospecter\Core\Prospecting\Application\ToDo\KeepToDoOfAttachedContact\KeepToDoOfAttachedContact;
use Prospecter\Core\Prospecting\Application\ToDo\NoteOrganizationToDo\NoteOrganizationToDo;
use Prospecter\Core\Prospecting\Application\ToDo\NoteToDo\NoteToDo;
use Prospecter\Core\Prospecting\Application\ToDo\ReviseToDo\ReviseToDo;
use Prospecter\Core\Prospecting\Application\ToDo\StopKeepingToDo\StopKeepingToDo;
use Prospecter\Core\Prospecting\Application\ToDo\TickOffToDo\TickOffToDo;
use Prospecter\Core\Prospecting\Application\ToDo\TransferToDo\TransferToDo;
use Prospecter\Core\Prospecting\Application\ToDo\UntickToDo\UntickToDo;
use Prospecter\Core\Prospecting\Application\ToDo\ViewMyToDos\ViewMyToDos;
use Prospecter\Core\Prospecting\Application\ToDo\ViewOrganizationToDos\ViewOrganizationToDos;
use Prospecter\Core\Prospecting\Application\ToDo\ViewToDo\ViewToDo;
use Prospecter\Core\Prospecting\Application\ToDo\ViewToDos\ViewToDos;
use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\Prospecting\Application\ToDoList;
use Prospecter\Core\Prospecting\Domain\Event\ToDoLeftWithoutOrganization;
use Prospecter\Core\Prospecting\Domain\Event\ToDoTransferred;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;

/**
 * The contacts' and the organizations' to-dos. In the scenarios, « elle » is the last to-do logged.
 */
final class ToDoContext implements Context
{
    use SharesTheScenario;

    private const string FRENCH_DAY = 'd/m/Y';

    private ?string $lastNoted = null;
    private string $lastNotedFor = '';
    /** @var array<string, string> the to-dos logged, by their text */
    private array $noted = [];
    /** @var list<ToDoInList>|null */
    private ?array $mine = null;
    private ?ToDoInList $viewed = null;

    #[Given('/^(?<done>j\'ai noté|je note) à faire pour "(?<for>[^"]+)" "(?<text>[^"]*)" pour le (?<day>\S+)(?: à (?<time>\S+))?$/')]
    public function iNoteAToDo(string $done, string $for, string $text, string $day, string $time = ''): void
    {
        $this->note($this->application->signedIn(), $for, $text, $day, $time);

        if ('j\'ai noté' === $done) {
            $this->expectNoted();
        }
    }

    #[Given('/^"(?<member>[^"]+)" a noté à faire pour "(?<for>[^"]+)" "(?<text>[^"]*)" pour le (?<day>\S+)$/')]
    public function aMemberNotedAToDo(string $member, string $for, string $text, string $day): void
    {
        $this->note($this->scenario->memberIdOf($member)->value, $for, $text, $day, '');
        $this->expectNoted();
    }

    #[When('je la coche')]
    public function iTickItOff(): void
    {
        $this->application->dispatch(new TickOffToDo($this->application->signedIn(), $this->theToDo(), $this->application->now()));
    }

    #[Given('je l\'ai cochée')]
    public function iTickedItOff(): void
    {
        $this->iTickItOff();
        $this->scenario->itIsNotRefused();
    }

    #[Given('j\'ai coché :text')]
    public function iTickedOff(string $text): void
    {
        $this->application->dispatch(new TickOffToDo($this->application->signedIn(), $this->noted[$text] ?? throw new \LogicException(sprintf('No to-do "%s" in the scenario', $text)), $this->application->now()));
        $this->scenario->itIsNotRefused();
    }

    #[When('je la décoche')]
    public function iUntickIt(): void
    {
        $this->application->dispatch(new UntickToDo($this->application->signedIn(), $this->theToDo(), $this->application->now()));
    }

    #[When('/^je la modifie en "(?<text>[^"]*)" pour le (?<day>\S+)(?: à (?<time>\S+))?$/')]
    public function iReviseIt(string $text, string $day, string $time = ''): void
    {
        $this->application->dispatch(new ReviseToDo($this->application->signedIn(), $this->theToDo(), $text, self::dayOf($day), self::timeOf($time), $this->application->now()));
    }

    #[When('je la supprime')]
    public function iEraseIt(): void
    {
        $this->application->dispatch(new EraseToDo($this->application->signedIn(), $this->theToDo(), $this->application->now()));
    }

    #[When('je consulte mes actions à faire')]
    public function iViewMyToDos(): void
    {
        $this->mine = $this->application->viewMyToDos(new ViewMyToDos($this->application->signedIn()))?->toDos;
    }

    #[When('je consulte les actions à faire de :name')]
    public function iViewTheToDosOf(string $name): void
    {
        $this->viewToDosOf($name);
    }

    #[When('je la consulte')]
    public function iViewIt(): void
    {
        $this->viewed = $this->application->viewToDo(new ViewToDo($this->theToDo()));
    }

    #[Then('je peux sur l\'action à faire :')]
    public function iMayOnTheToDo(TableNode $table): void
    {
        $viewed = Expect::present($this->viewed, sprintf('The to-do was expected, got: %s', $this->application->refusal()?->getMessage()));

        Expect::same($table->getColumn(0), Vocabulary::describeIntents($viewed->possibleIntents));
    }

    #[When('l\'action à faire à effacer est publiée de nouveau')]
    public function theToDoToEraseIsPublishedAgain(): void
    {
        $published = $this->application->events->published(ToDoLeftWithoutOrganization::class);
        $this->application->publishAgain(Expect::present(array_last($published), 'No to-do to erase was published'));
    }

    #[When('la réaction à l\'effacement du contact efface l\'action à faire :text')]
    public function theReactionToTheErasureErasesTheToDo(string $text): void
    {
        $this->eraseForgottenContactsToDo($this->notedAs($text));
    }

    #[When('la réaction à l\'effacement du contact efface une action à faire effacée depuis')]
    public function theReactionToTheErasureErasesAToDoErasedSince(): void
    {
        $this->eraseForgottenContactsToDo($this->application->newIdentity());
    }

    private function eraseForgottenContactsToDo(string $toDo): void
    {
        $this->application->dispatch(new EraseToDoOfForgottenContact($this->scenario->meAsProspector()->accountId->value, $this->application->signedIn(), $toDo, $this->application->now()));
    }

    #[When('la réaction au rattachement à :organization garde l\'action à faire :text')]
    public function theReactionToTheAttachmentKeepsTheToDo(string $organization, string $text): void
    {
        $this->keepAttachedContactsToDo($organization, $this->notedAs($text));
    }

    #[When('la réaction au rattachement à :organization garde une action à faire effacée depuis')]
    public function theReactionToTheAttachmentKeepsAToDoErasedSince(string $organization): void
    {
        $this->keepAttachedContactsToDo($organization, $this->application->newIdentity());
    }

    #[When('la réaction au transfert à :colleague transfère une action à faire effacée depuis')]
    public function theReactionToTheTransferTransfersAToDoErasedSince(string $colleague): void
    {
        $this->application->dispatch(new TransferToDo($this->scenario->meAsProspector()->accountId->value, $this->application->signedIn(), $this->scenario->memberIdOf($colleague)->value, $this->application->newIdentity(), $this->application->now()));
    }

    #[Then('le passage de :text à :colleague est publié')]
    public function itsTransferIsPublished(string $text, string $colleague): void
    {
        $toDo = $this->notedAs($text);
        $transferred = array_filter($this->application->events->published(ToDoTransferred::class), static fn (ToDoTransferred $event): bool => $event->toDo->value === $toDo);

        Expect::same([$this->scenario->memberIdOf($colleague)->value], array_values(array_map(static fn (ToDoTransferred $event): string => $event->colleague->value, $transferred)));
    }

    private function keepAttachedContactsToDo(string $organization, string $toDo): void
    {
        $this->application->dispatch(new KeepToDoOfAttachedContact($this->scenario->meAsProspector()->accountId->value, $this->application->signedIn(), $this->scenario->idOf($organization), $toDo, $this->application->now()));
    }

    #[When('la réaction à l\'arrêt de :organization cesse de garder l\'action à faire :text')]
    public function theReactionToTheStopStopsKeepingTheToDo(string $organization, string $text): void
    {
        $this->stopKeepingToDo($organization, $this->notedAs($text));
    }

    #[When('la réaction à l\'arrêt de :organization cesse de garder une action à faire effacée depuis')]
    public function theReactionToTheStopStopsKeepingAToDoErasedSince(string $organization): void
    {
        $this->stopKeepingToDo($organization, $this->application->newIdentity());
    }

    private function stopKeepingToDo(string $organization, string $toDo): void
    {
        $this->application->dispatch(new StopKeepingToDo($this->application->signedIn(), $this->scenario->idOf($organization), $toDo, $this->application->now()));
    }

    private function notedAs(string $text): string
    {
        return Expect::present($this->noted[$text] ?? null, sprintf('No to-do "%s" was noted', $text));
    }

    #[Then('les actions à faire de :name sont :')]
    public function theToDosAre(string $name, TableNode $table): void
    {
        $columns = array_flip($table->getRow(0));

        Expect::same($table->getColumnsHash(), array_map(static fn (ToDoInList $toDo): array => array_replace($columns, array_intersect_key(self::describe($toDo), $columns)), $this->toDosOf($name)));
    }

    #[Then('les actions à faire de :name sont détenues par :')]
    public function theToDosAreHeldBy(string $name, TableNode $table): void
    {
        Expect::same($table->getColumnsHash(), array_map(fn (ToDoInList $toDo): array => ['texte' => $toDo->text, 'détenteur' => $this->scenario->nameOfMember(new MemberId($toDo->heldBy))], $this->toDosOf($name)));
    }

    #[Then('mes actions à faire sont :')]
    public function myToDosAre(TableNode $table): void
    {
        $columns = array_flip($table->getRow(0));

        Expect::same($table->getColumnsHash(), array_map(static fn (ToDoInList $toDo): array => array_replace($columns, array_intersect_key(self::describe($toDo), $columns)), $this->mine()));
    }

    #[Then('/^son échéance est le (?<day>\S+) à (?<time>\S+)$/')]
    public function itIsDueOn(string $day, string $time): void
    {
        $toDo = $this->stored();

        Expect::same([self::dayOf($day), self::timeOf($time)], [$toDo?->dueOn, $toDo?->dueAt]);
    }

    #[Then('/^elle est faite, le (?<day>\S+) à (?<time>\S+)$/')]
    public function itIsDone(string $day, string $time): void
    {
        $this->scenario->itIsNotRefused();

        $doneAt = $this->stored()?->doneAt;

        Expect::same(Vocabulary::describeFrenchMoment(Vocabulary::frenchMoment(sprintf('%s à %s', $day, $time))), null === $doneAt ? null : Vocabulary::describeFrenchMoment($doneAt));
    }

    #[Then('elle est dans les actions à faire de :name')]
    public function itIsAmongTheToDosOf(string $name): void
    {
        $this->expectNoted();

        Expect::that(array_any($this->toDosOf($name), fn (ToDoInList $toDo): bool => $toDo->id === $this->lastNoted), sprintf('The to-do is not among those of %s', $name));
    }

    #[Then('elle n\'est gardée que pour :name')]
    public function itIsKeptOnlyFor(string $name): void
    {
        Expect::same([$this->scenario->idOf($name)], Expect::present($this->stored(), 'The to-do is gone')->organizationIds);
    }

    #[Then('elle n\'y est pas')]
    public function itIsNotAmongMine(): void
    {
        Expect::that(!array_any($this->mine(), fn (ToDoInList $toDo): bool => $toDo->id === $this->lastNoted), 'The to-do is among mine');
    }

    #[Then('elle est sur la fiche de :contact, au nom de :member')]
    public function itIsOnTheCardOfHeldBy(string $contact, string $member): void
    {
        $toDo = array_find($this->toDosOf($contact), fn (ToDoInList $toDo): bool => $toDo->id === $this->lastNoted);

        Expect::same($this->scenario->memberIdOf($member)->value, $toDo?->heldBy);
    }

    #[Then('elle n\'existe plus')]
    public function itIsGone(): void
    {
        $lastNoted = Expect::present($this->lastNoted, 'A to-do was expected to be noted');
        Expect::same(null, $this->application->database->toDo((string) $lastNoted));
    }

    #[Then(':name n\'a plus d\'action à faire')]
    public function hasNoToDoAnyMore(string $name): void
    {
        Expect::same([], $this->toDosOf($name));
    }

    private function note(string $prospectorId, string $for, string $text, string $day, string $time): void
    {
        $id = $this->application->newIdentity();
        $this->application->dispatch($this->scenario->isAnOrganization($for)
            ? new NoteOrganizationToDo($prospectorId, $id, $this->scenario->idOf($for), $text, self::dayOf($day), self::timeOf($time), $this->application->now())
            : new NoteToDo($prospectorId, $id, $this->scenario->personIdOf($for), $text, self::dayOf($day), self::timeOf($time), $this->application->now()));
        $this->lastNoted = null === $this->application->refusal() ? $id : null;
        $this->lastNotedFor = $for;
        $this->noted[$text] = $id;
    }

    private function expectNoted(): void
    {
        Expect::that(null !== $this->lastNoted, sprintf('A to-do was expected to be noted, got: %s', $this->application->refusal()?->getMessage()));
    }

    private function theToDo(): string
    {
        $this->expectNoted();

        return (string) $this->lastNoted;
    }

    /**
     * The last to-do logged, as its contact's or its organization's list reads it.
     */
    private function stored(): ?ToDoInList
    {
        $this->expectNoted();

        return array_find($this->toDosOf($this->lastNotedFor), fn (ToDoInList $toDo): bool => $toDo->id === $this->lastNoted);
    }

    /**
     * @return list<ToDoInList>
     */
    private function toDosOf(string $name): array
    {
        $toDos = Expect::present($this->viewToDosOf($name), sprintf('The to-dos were expected, got: %s', $this->application->refusal()?->getMessage()));

        return $toDos->toDos;
    }

    private function viewToDosOf(string $name): ?ToDoList
    {
        return $this->scenario->isAnOrganization($name)
            ? $this->application->viewOrganizationToDos(new ViewOrganizationToDos($this->scenario->idOf($name)))
            : $this->application->viewToDos(new ViewToDos($this->application->signedIn(), $this->scenario->personIdOf($name)));
    }

    /**
     * @return list<ToDoInList>
     */
    private function mine(): array
    {
        return Expect::present($this->mine, sprintf('My to-dos were expected, got: %s', $this->application->refusal()?->getMessage()));
    }

    private static function dayOf(string $frenchDay): string
    {
        $day = \DateTimeImmutable::createFromFormat('!'.self::FRENCH_DAY, $frenchDay);

        return false === $day ? $frenchDay : $day->format('Y-m-d');
    }

    private static function timeOf(string $frenchTime): ?string
    {
        return '' === $frenchTime ? null : (string) preg_replace_callback('/^(\d{1,2})h(\d{2})$/', static fn (array $hour): string => sprintf('%02d:%s', $hour[1], $hour[2]), $frenchTime);
    }

    /**
     * @return array<string, string>
     */
    private static function describe(ToDoInList $toDo): array
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $toDo->dueOn);

        return [
            'échéance' => trim(sprintf('%s %s', false === $day ? $toDo->dueOn : $day->format(self::FRENCH_DAY), $toDo->dueAt ?? '')),
            'texte' => $toDo->text,
            'faite' => Vocabulary::describeYesOrNo($toDo->isDone()),
        ];
    }
}
