<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Due;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Task;
use Prospecter\Core\Prospecting\Domain\Model\ToDo;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * A to-do a policy's test reads through its retriever's double: what the member has to do for the contact.
 */
final class NotedToDo
{
    private const string AT = '2026-11-20 09:00 UTC';

    /**
     * @param list<string> $keptFor the organizations that keep it, none for a to-do for a contact to attach
     */
    public static function with(string $id, ContactId $contact, string $accountId, string $memberId, array $keptFor = []): ToDo
    {
        $gesture = new Gesture(new AccountId($accountId), new MemberId($memberId), new \DateTimeImmutable(self::AT));
        $correspondent = new ContactCorrespondent($contact, array_map(static fn (string $organization): OrganizationId => new OrganizationId($organization), $keptFor));

        return ToDo::noted($gesture, new ToDoId($id), $correspondent, new Task('Envoyer la proposition', new Due('2026-11-27')));
    }
}
