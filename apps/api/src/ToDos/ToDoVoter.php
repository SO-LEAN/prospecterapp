<?php

declare(strict_types=1);

namespace App\ToDos;

use App\Security\AccountResourceVoter;
use Prospecter\Core\Prospecting\Application\ToDoInList;

/**
 * @extends AccountResourceVoter<ToDoInList>
 */
final class ToDoVoter extends AccountResourceVoter
{
    public const string ACCESS = 'TO_DO_ACCESS';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::ACCESS === $attribute && $subject instanceof ToDoInList;
    }

    protected function accountOf(object $subject): string
    {
        return $subject->accountId;
    }

    protected function unknownReason(): string
    {
        return 'unknownToDo';
    }
}
