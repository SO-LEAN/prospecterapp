<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Persistence\Write;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownToDo;
use Prospecter\Core\Prospecting\Domain\Model\ToDo;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\Prospecting\Domain\Repository\ToDoRepository;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * A list of to-dos is read whole, because each list holds only a handful.
 */
final readonly class DynamoToDoRepository implements ToDoRepository
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function get(ToDoId $id): ToDo
    {
        $item = $this->prospectingTable->item(ToDoKeys::toDo($id->value), ToDoKeys::TO_DO) ?? throw UnknownToDo::identifiedBy($id);

        return ToDoDocument::toDo($item['toDo']);
    }

    public function save(ToDo $toDo): void
    {
        $document = ToDoDocument::of($toDo);
        $stored = $this->prospectingTable->item(ToDoKeys::toDo($toDo->id()->value), ToDoKeys::TO_DO);

        $this->prospectingTable->transact([
            $this->prospectingTable->putting($this->itemOf($document)),
            ...$this->linksToItsOrganizations($toDo->id()->value, Typed::strings($document['keptFor']), self::storedKeptFor($stored)),
            $this->prospectingTable->putting(self::linkInTheCalendarOfItsHolder($document)),
            ...$this->linkInTheCalendarOfItsFormerHolder($document, $stored),
        ]);
    }

    /**
     * @param array<string, mixed>      $document
     * @param array<string, mixed>|null $stored   the to-do's item as stored, null for a new to-do
     *
     * @return list<Write>
     */
    private function linkInTheCalendarOfItsFormerHolder(array $document, ?array $stored): array
    {
        $holder = Typed::string($document['createdBy']);
        $formerHolder = null === $stored ? $holder : Typed::string(Typed::document($stored['toDo'])['createdBy']);

        return $formerHolder === $holder ? [] : [$this->prospectingTable->deleting(ToDoKeys::calendar($formerHolder), ToDoKeys::toDo(Typed::string($document['id'])))];
    }

    public function remove(ToDo $toDo): void
    {
        $id = $toDo->id()->value;
        $stored = $this->prospectingTable->item(ToDoKeys::toDo($id), ToDoKeys::TO_DO);

        $this->prospectingTable->transact([
            $this->prospectingTable->deleting(ToDoKeys::toDo($id), ToDoKeys::TO_DO),
            ...$this->linksToItsOrganizations($id, [], self::storedKeptFor($stored)),
            $this->prospectingTable->deleting(ToDoKeys::calendar(Typed::string(ToDoDocument::of($toDo)['createdBy'])), ToDoKeys::toDo($id)),
        ]);
    }

    /**
     * @param array<string, mixed>|null $stored the to-do's item as stored, null for a new to-do
     *
     * @return list<string>
     */
    private static function storedKeptFor(?array $stored): array
    {
        return null === $stored ? [] : Typed::strings(Typed::document($stored['toDo'])['keptFor'] ?? []);
    }

    public function writeTheKeysAgain(): int
    {
        $items = $this->prospectingTable->scan(ToDoKeys::TO_DO.'#');
        $this->prospectingTable->batch(array_map(static fn (array $item): array => self::linkInTheCalendarOfItsHolder(Typed::document($item['toDo'])), $items));

        return count($items);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function itemsKeptFor(#[Target] Table $prospectingTable, string $organization): array
    {
        $links = $prospectingTable->query(ToDoKeys::keptFor($organization));

        return $prospectingTable->items(array_map(static fn (string $toDo): array => [$toDo, ToDoKeys::TO_DO], Typed::strings(array_column($links, 'SK'))));
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array{PK: string, SK: string, ...<string, mixed>}
     */
    private function itemOf(array $document): array
    {
        $id = Typed::string($document['id']);
        $contact = Typed::stringOrNull($document['contact']);
        $amongThoseOfItsContact = null === $contact ? [] : [
            'GSI1PK' => ToDoKeys::ofContact(Typed::string($document['accountId']), $contact),
            'GSI1SK' => $id,
        ];
        $stillToDoByItsHolder = null !== $document['doneAt'] ? [] : [
            'GSI2PK' => ToDoKeys::stillToDoBy(Typed::string($document['createdBy'])),
            'GSI2SK' => $id,
        ];

        return [
            'PK' => ToDoKeys::toDo($id),
            'SK' => ToDoKeys::TO_DO,
            ...$amongThoseOfItsContact,
            ...$stillToDoByItsHolder,
            'toDo' => $document,
        ];
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array{PK: string, SK: string, GSI1PK: string, GSI1SK: string}
     */
    private static function linkInTheCalendarOfItsHolder(array $document): array
    {
        $calendar = ToDoKeys::calendar(Typed::string($document['createdBy']));

        return ['PK' => $calendar, 'SK' => ToDoKeys::toDo(Typed::string($document['id'])), 'GSI1PK' => $calendar, 'GSI1SK' => ToDoKeys::calendarPositionOf($document)];
    }

    /**
     * @param list<string> $keptFor
     * @param list<string> $storedKeptFor
     *
     * @return list<Write>
     */
    private function linksToItsOrganizations(string $id, array $keptFor, array $storedKeptFor): array
    {
        $toDo = ToDoKeys::toDo($id);

        return [
            ...array_map(fn (string $organization): Write => $this->prospectingTable->putting(['PK' => ToDoKeys::keptFor($organization), 'SK' => $toDo]), $keptFor),
            ...array_map(fn (string $organization): Write => $this->prospectingTable->deleting(ToDoKeys::keptFor($organization), $toDo), array_values(array_diff($storedKeptFor, $keptFor))),
        ];
    }
}
