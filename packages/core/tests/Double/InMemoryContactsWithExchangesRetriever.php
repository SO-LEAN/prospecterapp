<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Port\ContactsWithExchangesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;

final readonly class InMemoryContactsWithExchangesRetriever implements ContactsWithExchangesRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function all(): iterable
    {
        foreach ($this->database->exchanges() as $exchange) {
            $contact = StateOf::the($exchange)->objectOrNull('contact', ContactId::class);

            if (null !== $contact) {
                yield $contact->value => $exchange->accountId()->value;
            }
        }
    }
}
