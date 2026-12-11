<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\FollowUpSourceRetriever;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the organization's timeline in `GSI1` (`ORGANIZATION_TIMELINE#<organization>`). After the moment, it reads
 * every exchange: the timeline lists a cancelled one at the moment of its cancellation, so only planned ones are left.
 * Before the moment, it reads slice after slice until it finds a held exchange. The index is not read consistently,
 * so it may lag behind a recent change. The exchanges' items are then read by their keys.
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

        return [...$this->lastHeldIn($accountId, $timeline, $asOf), ...$toCome];
    }

    /**
     * @return list<HeldExchange> the last exchange held before the moment, or none
     */
    private function lastHeldIn(AccountId $accountId, string $timeline, \DateTimeImmutable $asOf): array
    {
        $before = ExchangeKeys::positionAfter($asOf);

        do {
            $links = $this->prospectingTable->query($timeline, Table::BY_GSI1, $before, self::SLICE);
            $held = array_filter($this->heldIn($accountId, $links), static fn (HeldExchange $exchange): bool => ExchangeStatus::from($exchange->status)->wasHeld());
            usort($held, static fn (HeldExchange $one, HeldExchange $other): int => $other->startsAt <=> $one->startsAt);
            $before = Typed::stringOrNull(array_last($links)['GSI1SK'] ?? null);
        } while ([] === $held && self::SLICE === count($links));

        return array_slice($held, 0, 1);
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
