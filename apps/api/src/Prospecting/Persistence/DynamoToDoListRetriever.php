<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownToDo;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the to-dos from the items `DynamoToDoRepository` writes, without restoring them (ADR 0088).
 */
final readonly class DynamoToDoListRetriever implements ToDoListRetriever
{
    public function __construct(#[Target] private Table $prospectingTable, private DynamoAccountContacts $accountContacts)
    {
    }

    public function get(ToDoId $id): ToDoInList
    {
        $item = $this->prospectingTable->item(ToDoKeys::toDo($id->value), ToDoKeys::TO_DO) ?? throw UnknownToDo::identifiedBy($id);

        return ToDoDocument::inList($item['toDo']);
    }

    public function forContact(ContactId $contact, AccountId $accountId): array
    {
        return self::inList($this->prospectingTable->query(ToDoKeys::ofContact($accountId->value, $contact->value), Table::BY_GSI1));
    }

    public function keptFor(OrganizationId $organization): array
    {
        return self::inList(DynamoToDoRepository::itemsKeptFor($this->prospectingTable, $organization->value));
    }

    public function ofContact(ContactId $contact, Prospector $reader): array
    {
        $this->accountContacts->ensureIsAContact($contact, $reader->accountId);

        return ToDoInList::inOrder($this->forContact($contact, $reader->accountId));
    }

    /**
     * Reads the organization's item `ORGANIZATION#<id>` / `ORGANIZATION` first, to refuse an organization no longer
     * prospected.
     */
    public function ofOrganization(OrganizationId $organization): array
    {
        if (null === $this->prospectingTable->item(OrganizationKeys::organization($organization->value), OrganizationKeys::ORGANIZATION)) {
            throw UnknownOrganization::identifiedBy($organization);
        }

        return ToDoInList::inOrder($this->keptFor($organization));
    }

    public function stillToDoBy(MemberId $holder): array
    {
        return ToDoInList::inOrder(self::inList($this->prospectingTable->query(ToDoKeys::stillToDoBy($holder->value), Table::BY_GSI2)));
    }

    /**
     * Returns the to-dos the member holds that are due on a day of the period, done or not. The days are read on the
     * reader's clock. The to-dos are sorted by their due as written: by day, a to-do without an hour before those of
     * the same day with one, then by id (ADR 0134). It reads the links in the holder's calendar between the period's
     * first and last days, in one query, and leaves out a to-do erased meanwhile.
     *
     * @return list<ToDoInList>
     */
    public function dueIn(MemberId $holder, CalendarPeriod $period): array
    {
        $links = $this->prospectingTable->queryBetween(ToDoKeys::calendar($holder->value), Table::BY_GSI1, ToDoKeys::dayStart($period->firstDay()), ToDoKeys::dayEnd($period->lastDay()));

        return self::inList($this->prospectingTable->itemsInTheOrderOf(Typed::strings(array_column($links, 'SK')), ToDoKeys::TO_DO));
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return list<ToDoInList>
     */
    private static function inList(array $items): array
    {
        return array_map(static fn (array $item): ToDoInList => ToDoDocument::inList($item['toDo']), $items);
    }
}
