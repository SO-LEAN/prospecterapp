<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Typed;

final class ToDoKeys
{
    public const string TO_DO = 'TODO';

    public static function toDo(string $id): string
    {
        return self::TO_DO.'#'.$id;
    }

    public static function keptFor(string $organization): string
    {
        return 'TODOS#'.$organization;
    }

    public static function ofContact(string $accountId, string $contact): string
    {
        return sprintf('CONTACT_TODOS#%s#%s', $accountId, $contact);
    }

    public static function stillToDoBy(string $member): string
    {
        return 'STILL_TO_DO#'.$member;
    }

    public static function calendar(string $member): string
    {
        return 'TODO_CALENDAR#'.$member;
    }

    /**
     * A to-do without an hour comes before those of its day with one.
     *
     * @param array<string, mixed> $document
     */
    public static function calendarPositionOf(array $document): string
    {
        $due = Typed::document($document['due']);

        return sprintf('%s#%s#%s', Typed::string($due['day']), Typed::stringOrNull($due['time'] ?? null) ?? '', Typed::string($document['id']));
    }

    public static function dayStart(string $day): string
    {
        return $day;
    }

    public static function dayEnd(string $day): string
    {
        return $day.'#~';
    }
}
