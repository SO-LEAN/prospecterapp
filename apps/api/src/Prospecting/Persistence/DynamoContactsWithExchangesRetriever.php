<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Port\ContactsWithExchangesRetriever;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Scans the items `EXCHANGE#<id>` / `EXCHANGE` that `DynamoExchangeRepository` writes, and names the contact of each
 * exchange with one.
 */
final readonly class DynamoContactsWithExchangesRetriever implements ContactsWithExchangesRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function all(): iterable
    {
        foreach ($this->prospectingTable->scan(ExchangeKeys::exchange('')) as $item) {
            $exchange = ExchangeKeys::EXCHANGE === $item['SK'] ? Typed::document($item['exchange']) : [];
            $contact = Typed::stringOrNull($exchange['contact'] ?? null);

            if (null !== $contact) {
                yield $contact => Typed::string($exchange['accountId']);
            }
        }
    }
}
