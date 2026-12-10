<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Port\ExchangeIdsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the exchanges' ids from the items `DynamoExchangeRepository` writes: the contact's timeline (`GSI1`) and
 * the links `EXCHANGES#<organization>` / `EXCHANGE#<id>`. It restores no exchange (ADR 0088).
 */
final readonly class DynamoExchangeIdsRetriever implements ExchangeIdsRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function withContact(ContactId $contact, AccountId $accountId): array
    {
        $items = $this->prospectingTable->query(ExchangeKeys::timeline($accountId->value, $contact->value), Table::BY_GSI1);

        return array_map(static fn (array $item): string => Typed::string(Typed::document($item['exchange'])['id']), $items);
    }

    public function keptFor(OrganizationId $organization): array
    {
        $links = $this->prospectingTable->query(ExchangeKeys::keptFor($organization->value));

        return array_map(static fn (array $link): string => substr(Typed::string($link['SK']), strlen(ExchangeKeys::exchange(''))), $links);
    }
}
