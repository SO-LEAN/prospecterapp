<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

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
use Prospecter\Core\Prospecting\Domain\Rule\ToDoPossibilities;
use Prospecter\Core\SharedKernel\Domain\Event\RecordsEvents;
use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;
use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Aggregate root: work a prospector has to prepare for a contact or an organization, without them present. It is due
 * on a day (ADR 0113). Its author, the member who logged it, holds it until they transfer its contact to a colleague.
 * Its text may hold personal data. Like an exchange, it is kept for the organizations the contact is part of when it is
 * logged, or for the organization itself. It lives as long as one of them is prospected. Unlike an exchange, it is
 * erased with its contact.
 */
final class ToDo implements ReleasesEvents
{
    use RecordsEvents;

    private string $text;
    private \DateTimeImmutable $modifiedAt;
    private ?\DateTimeImmutable $doneAt = null;

    /**
     * @param list<OrganizationId> $keptFor
     *
     * @throws ToDoWithoutText
     */
    private function __construct(
        private readonly ToDoId $id,
        private readonly AccountId $accountId,
        private MemberId $holder,
        private readonly ?ContactId $contact,
        private array $keptFor,
        string $text,
        private Due $due,
        private readonly \DateTimeImmutable $createdAt,
    ) {
        $this->text = self::said($text);
        $this->modifiedAt = $createdAt;
    }

    /**
     * Like an exchange, the to-do is kept for its correspondent's current organizations. These are the organizations
     * the contact is part of, or the organization itself.
     *
     * @throws ToDoWithoutText
     */
    public static function noted(Gesture $gesture, ToDoId $id, ContactCorrespondent|OrganizationCorrespondent $correspondent, Task $task): self
    {
        $toDo = new self($id, $gesture->accountId, $gesture->by, $correspondent->contact, $correspondent->keptFor, $task->text, $task->due, $gesture->at);
        $toDo->recordThat(new ToDoNoted($gesture->accountId, $gesture->by, $id, $gesture->at));

        return $toDo;
    }

    /**
     * @throws ToDoWithoutText
     */
    private static function said(string $text): string
    {
        $said = trim($text);

        return '' === $said ? throw ToDoWithoutText::because('A to-do needs a text', 'text') : $said;
    }

    public function id(): ToDoId
    {
        return $this->id;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function isKeptForAnOrganization(): bool
    {
        return [] !== $this->keptFor;
    }

    /**
     * A member attached its contact to an organization. From now on, that organization keeps the to-do (ADR 0146).
     */
    public function keepFor(OrganizationId $organization, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->keptFor = [$organization];
        $this->modifiedAt = $at;
        $this->recordThat(new ToDoKeptFor($this->accountId, $by, $this->id, $organization, $at));
    }

    /**
     * Its holder transferred its contact to a colleague. The colleague holds the to-do from then on, while it is still
     * to do. A done to-do stays with the member who did it, and a to-do another member holds stays theirs.
     */
    public function transferTo(MemberId $colleague, MemberId $by, \DateTimeImmutable $at): void
    {
        if (!$this->isStillToDoBy($by)) {
            return;
        }

        $this->holder = $colleague;
        $this->modifiedAt = $at;
        $this->recordThat(new ToDoTransferred($this->accountId, $by, $this->id, $colleague, $at));
    }

    private function isStillToDoBy(MemberId $member): bool
    {
        return null === $this->doneAt && $this->holder->equals($member);
    }

    /**
     * @throws ToDoWithoutText
     */
    public function revise(string $text, Due $due, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ToDoIntent::ReviseToDo);
        $this->text = self::said($text);
        $this->due = $due;
        $this->modifiedAt = $at;
        $this->recordThat(new ToDoRevised($this->accountId, $by, $this->id, $at));
    }

    /**
     * @throws NotPossibleInItsState
     */
    public function tickOff(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ToDoIntent::TickOffToDo);
        $this->doneAt = $at;
        $this->modifiedAt = $at;
        $this->recordThat(new ToDoTickedOff($this->accountId, $by, $this->id, $at));
    }

    /**
     * @throws NotPossibleInItsState
     */
    public function untick(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ToDoIntent::UntickToDo);
        $this->doneAt = null;
        $this->modifiedAt = $at;
        $this->recordThat(new ToDoUnticked($this->accountId, $by, $this->id, $at));
    }

    /**
     * The to-do is erased everywhere once the repository removes it.
     */
    public function erase(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ToDoIntent::EraseToDo);
        $this->recordThat(new ToDoErased($this->accountId, $by, $this->id, $at, $this->keptFor));
    }

    /**
     * The account stopped prospecting this organization. A to-do that no organization keeps any more must not stay
     * (ToDoLeftWithoutOrganization). An organization that no longer keeps it changes nothing.
     */
    public function stopKeepingFor(OrganizationId $organization, MemberId $by, \DateTimeImmutable $at): void
    {
        if (!array_any($this->keptFor, $organization->equals(...))) {
            return;
        }

        $this->keptFor = array_values(array_filter($this->keptFor, static fn (OrganizationId $keptFor): bool => !$keptFor->equals($organization)));
        $this->modifiedAt = $at;
        $this->recordThat(new ToDoNoLongerKeptFor($this->accountId, $by, $this->id, $organization, $at));

        if (!$this->isKeptForAnOrganization()) {
            $this->recordThat(new ToDoLeftWithoutOrganization($this->accountId, $by, $this->id, $at));
        }
    }

    /**
     * @throws NotPossibleInItsState
     */
    private function ensurePossible(ToDoIntent $intent): void
    {
        if (in_array($intent, ToDoPossibilities::given(null !== $this->doneAt), true)) {
            return;
        }

        throw NotPossibleInItsState::because(ToDoIntent::TickOffToDo === $intent ? 'This to-do is already done' : 'This to-do is not done yet');
    }
}
