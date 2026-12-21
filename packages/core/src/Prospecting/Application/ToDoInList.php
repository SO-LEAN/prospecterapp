<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application;

/**
 * A to-do as a list shows it. Each list has a handful, read whole (ADR 0113).
 */
final readonly class ToDoInList
{
    /**
     * @param string|null  $personId        its contact, none for the organization itself
     * @param list<string> $organizationIds the organizations it is kept for
     * @param string       $dueOn           the day it is due, `Y-m-d`
     * @param string|null  $dueAt           the hour of that day, `H:i`, when said
     * @param string       $heldBy          the member who logged it and holds it
     * @param list<string> $possibleIntents the names of what its state offers now: ReviseToDo, TickOffToDo, UntickToDo, EraseToDo
     */
    public function __construct(
        public string $id,
        public string $accountId,
        public ?string $personId,
        public array $organizationIds,
        public string $text,
        public string $dueOn,
        public ?string $dueAt,
        public ?\DateTimeImmutable $doneAt,
        public string $heldBy,
        public array $possibleIntents,
    ) {
    }

    public function isDone(): bool
    {
        return null !== $this->doneAt;
    }

    /**
     * Those to do come first, soonest due first, and a day without an hour comes before that day's hours. Those done
     * follow, last done first.
     *
     * @param list<self> $toDos
     *
     * @return list<self>
     */
    #[\NoDiscard]
    public static function inOrder(array $toDos): array
    {
        usort($toDos, static fn (self $a, self $b): int => $a->isDone() <=> $b->isDone() ?: self::lastDoneFirst($a, $b) ?: self::soonestDueFirst($a, $b));

        return $toDos;
    }

    private static function lastDoneFirst(self $a, self $b): int
    {
        return $b->doneAt <=> $a->doneAt;
    }

    private static function soonestDueFirst(self $a, self $b): int
    {
        return $a->due() <=> $b->due();
    }

    private function due(): string
    {
        return sprintf('%s %s', $this->dueOn, $this->dueAt ?? '');
    }
}
