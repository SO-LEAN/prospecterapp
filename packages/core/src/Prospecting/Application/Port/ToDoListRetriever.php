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

/**
 * Reads the to-dos without restoring them (ADR 0088). Each to-do says what its state offers (`ToDoPossibilities`).
 * The lists the views read come in order (`ToDoInList::inOrder()`). The lists the reactions read come in no order.
 */
interface ToDoListRetriever
{
    /**
     * @throws UnknownToDo
     */
    public function get(ToDoId $id): ToDoInList;

    /**
     * Returns the account's to-dos for the contact, done or not.
     *
     * @return list<ToDoInList>
     */
    public function forContact(ContactId $contact, AccountId $accountId): array;

    /**
     * Returns the to-dos kept for the organization, done or not. They are for the organization or for its contacts.
     *
     * @return list<ToDoInList>
     */
    public function keptFor(OrganizationId $organization): array;

    /**
     * Returns the reader's account's to-dos for the contact, done or not, in their list's order
     * (`ToDoInList::inOrder()`).
     *
     * @return list<ToDoInList>
     *
     * @throws UnknownContact when the person is no contact of the reader's account: none of its organizations names them,
     *                        and they wait to be attached in another account or nowhere
     */
    public function ofContact(ContactId $contact, Prospector $reader): array;

    /**
     * Returns the to-dos kept for the organization, done or not, in their list's order (`ToDoInList::inOrder()`).
     * They are for the organization or for its contacts.
     *
     * @return list<ToDoInList>
     *
     * @throws UnknownOrganization
     */
    public function ofOrganization(OrganizationId $organization): array;

    /**
     * Returns the to-dos the member holds that are still to do, in their list's order: the soonest due first.
     *
     * @return list<ToDoInList>
     */
    public function stillToDoBy(MemberId $holder): array;
}
