<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownToDo;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface ToDoListRetriever
{
    /**
     * @throws UnknownToDo
     */
    public function get(ToDoId $id): ToDoInList;

    /**
     * In no order.
     *
     * @return list<ToDoInList>
     */
    public function forContact(ContactId $contact, AccountId $accountId): array;

    /**
     * In no order.
     *
     * @return list<ToDoInList>
     */
    public function keptFor(OrganizationId $organization): array;

    /**
     * In `ToDoInList::inOrder()`'s order.
     *
     * @return list<ToDoInList>
     *
     * @throws UnknownContact
     */
    public function ofContact(ContactId $contact, Prospector $reader): array;

    /**
     * In `ToDoInList::inOrder()`'s order.
     *
     * @return list<ToDoInList>
     *
     * @throws UnknownOrganization
     */
    public function ofOrganization(OrganizationId $organization): array;

    /**
     * In `ToDoInList::inOrder()`'s order.
     *
     * @return list<ToDoInList>
     */
    public function stillToDoBy(MemberId $holder): array;
}
