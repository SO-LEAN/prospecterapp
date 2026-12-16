<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\ContactFollowUpSourceRetriever;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the contact's timeline in `GSI1` (`TIMELINE#<account>#<contact>`), the latest first, slice after slice until
 * it finds a conversation. It keeps the exchanges since, that one included, or all of them without one. The index
 * is not read consistently, so it may lag behind a recent change. The exchanges' items are then read by their keys.
 */
final readonly class DynamoContactFollowUpSourceRetriever implements ContactFollowUpSourceRetriever
{
    private const int SLICE = 20;

    public function __construct(#[Target] private Table $prospectingTable, private HeldExchangeRetriever $heldExchanges)
    {
    }

    public function exchangesWith(AccountId $accountId, ContactId $contact): array
    {
        $timeline = ExchangeKeys::timeline($accountId->value, $contact->value);
        $before = null;
        $read = [];

        do {
            $items = $this->prospectingTable->query($timeline, Table::BY_GSI1, $before, self::SLICE);
            $read = [...$read, ...$this->heldIn($accountId, $items)];
            $before = Typed::stringOrNull(array_last($items)['GSI1SK'] ?? null);
        } while (!array_any($read, self::isAConversation(...)) && self::SLICE === count($items));

        usort($read, static fn (HeldExchange $one, HeldExchange $other): int => $other->startsAt <=> $one->startsAt);
        $latestConversation = array_find_key($read, self::isAConversation(...));

        return array_slice($read, 0, null === $latestConversation ? null : $latestConversation + 1);
    }

    private static function isAConversation(HeldExchange $exchange): bool
    {
        return $exchange->tracked()->isAConversation();
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return list<HeldExchange>
     */
    private function heldIn(AccountId $accountId, array $items): array
    {
        $ids = array_map(static fn (array $item): ExchangeId => new ExchangeId(substr(Typed::string($item['PK']), strlen(ExchangeKeys::exchange('')))), $items);

        return [] === $ids ? [] : $this->heldExchanges->ofIds($accountId, $ids);
    }
}
