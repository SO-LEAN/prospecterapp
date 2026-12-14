<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\FollowUpSourceRetriever;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the organization's timeline in `GSI1` (`ORGANIZATION_TIMELINE#<organization>`). After the moment, it reads
 * every exchange. Before the moment, it reads slice after slice until it finds a conversation, and keeps the
 * exchanges since, that conversation included, or all of them without one. The index is not read consistently, so it
 * may lag behind a recent change. The exchanges' items are then read by their keys.
 */
final readonly class DynamoFollowUpSourceRetriever implements FollowUpSourceRetriever
{
    private const int SLICE = 20;

    public function __construct(#[Target] private Table $prospectingTable, private HeldExchangeRetriever $heldExchanges)
    {
    }

    public function exchangesOf(AccountId $accountId, OrganizationId $organization, \DateTimeImmutable $asOf): array
    {
        $timeline = ExchangeKeys::organizationTimeline($organization->value);
        $toCome = $this->heldIn($accountId, $this->prospectingTable->queryAfter($timeline, Table::BY_GSI1, ExchangeKeys::positionAfter($asOf)));

        return [...$this->sinceLatestConversationIn($accountId, $timeline, $asOf), ...$toCome];
    }

    /**
     * @return list<HeldExchange> the exchanges before the moment, back to the latest conversation
     */
    private function sinceLatestConversationIn(AccountId $accountId, string $timeline, \DateTimeImmutable $asOf): array
    {
        $before = ExchangeKeys::positionAfter($asOf);
        $read = [];

        do {
            $links = $this->prospectingTable->query($timeline, Table::BY_GSI1, $before, self::SLICE);
            $read = [...$read, ...$this->heldIn($accountId, $links)];
            $before = Typed::stringOrNull(array_last($links)['GSI1SK'] ?? null);
        } while (!array_any($read, self::isAConversation(...)) && self::SLICE === count($links));

        usort($read, static fn (HeldExchange $one, HeldExchange $other): int => $other->startsAt <=> $one->startsAt);
        $latestConversation = array_find_key($read, self::isAConversation(...));

        return array_slice($read, 0, null === $latestConversation ? null : $latestConversation + 1);
    }

    private static function isAConversation(HeldExchange $exchange): bool
    {
        return $exchange->tracked()->isAConversation();
    }

    /**
     * @param list<array<string, mixed>> $links
     *
     * @return list<HeldExchange>
     */
    private function heldIn(AccountId $accountId, array $links): array
    {
        $ids = array_map(static fn (array $link): ExchangeId => new ExchangeId(substr(Typed::string($link['SK']), strlen(ExchangeKeys::exchange('')))), $links);

        return [] === $ids ? [] : $this->heldExchanges->ofIds($accountId, $ids);
    }
}
