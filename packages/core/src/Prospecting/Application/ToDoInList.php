<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application;

/**
 * A list holds a handful of to-dos, read whole (ADR 0113).
 */
final readonly class ToDoInList
{
    /**
     * @param string|null  $personId        none for the organization itself
     * @param list<string> $organizationIds
     * @param string       $dueOn           `Y-m-d`
     * @param string|null  $dueAt           `H:i`, null when unsaid
     * @param list<string> $possibleIntents among `ReviseToDo`, `TickOffToDo`, `UntickToDo` and `EraseToDo`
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
