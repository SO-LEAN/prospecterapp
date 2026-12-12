<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\FollowUpSourceRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the organization's exchanges as the timeline's index shows them. A scenario can make the index lag behind the
 * exchanges (`lagBehind()`): it then shows them as they were at that moment, as DynamoDB may for an instant.
 */
final class InMemoryFollowUpSourceRetriever implements FollowUpSourceRetriever
{
    private ?InMemoryDatabase $asIndexed = null;

    public function __construct(private readonly InMemoryDatabase $database)
    {
    }

    public function lagBehind(): void
    {
        $this->asIndexed = $this->database->snapshot();
    }

    public function exchangesOf(AccountId $accountId, OrganizationId $organization, \DateTimeImmutable $asOf): array
    {
        $database = $this->asIndexed ?? $this->database;
        $kept = new InMemoryExchangeRepository($database)->keptFor($organization);
        $held = new InMemoryHeldExchangeRetriever($database)->ofIds($accountId, array_map(static fn (Exchange $exchange): ExchangeId => $exchange->id(), $kept));
        $past = array_filter($held, static fn (HeldExchange $exchange): bool => $exchange->startsAt <= $asOf && ExchangeStatus::from($exchange->status)->wasHeld());
        usort($past, static fn (HeldExchange $one, HeldExchange $other): int => $other->startsAt <=> $one->startsAt);
        $lastHeld = $past[0] ?? null;
        $planned = array_filter($held, static fn (HeldExchange $exchange): bool => ExchangeStatus::Planned->value === $exchange->status && ($exchange->startsAt > $asOf || $exchange->startsAt > $lastHeld?->startsAt));

        return [...array_slice($past, 0, 1), ...array_values($planned)];
    }
}
