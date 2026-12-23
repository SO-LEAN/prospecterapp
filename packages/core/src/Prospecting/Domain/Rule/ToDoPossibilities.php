<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

use Prospecter\Core\Prospecting\Domain\Model\ToDoIntent;

final class ToDoPossibilities
{
    /**
     * @return list<ToDoIntent>
     */
    #[\NoDiscard]
    public static function given(bool $done): array
    {
        return array_values(array_filter(ToDoIntent::cases(), static fn (ToDoIntent $intent): bool => match ($intent) {
            ToDoIntent::TickOffToDo => !$done,
            ToDoIntent::UntickToDo => $done,
            default => true,
        }));
    }
}
