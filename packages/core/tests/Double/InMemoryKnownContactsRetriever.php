<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Port\KnownContactsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;

final readonly class InMemoryKnownContactsRetriever implements KnownContactsRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function all(): iterable
    {
        foreach ($this->database->organizations() as $organization) {
            foreach (StateOf::the($organization)->listOf('contacts', ContactId::class) as $contact) {
                yield $contact->value => $organization->accountId()->value;
            }
        }

        foreach ($this->database->contactsToAttach() as $contactToAttach) {
            yield $contactToAttach->id()->value => $contactToAttach->accountId()->value;
        }
    }
}
