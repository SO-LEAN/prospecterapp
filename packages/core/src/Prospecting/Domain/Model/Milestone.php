<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

final readonly class Milestone
{
    public function __construct(public \DateTimeImmutable $at, public Channel $channel)
    {
    }

    /**
     * @param list<TrackedExchange> $exchanges
     */
    public static function lastHeldAmong(array $exchanges): ?self
    {
        return self::latestOf(array_filter($exchanges, static fn (TrackedExchange $exchange): bool => $exchange->status->wasHeld()));
    }

    /**
     * @param list<TrackedExchange> $exchanges
     */
    public static function lastConversationAmong(array $exchanges): ?self
    {
        return self::latestOf(array_filter($exchanges, static fn (TrackedExchange $exchange): bool => $exchange->isAConversation()));
    }

    /**
     * @param list<TrackedExchange> $exchanges
     */
    public static function missedCallAmong(array $exchanges): ?self
    {
        $lastDone = self::latestOf(array_filter($exchanges, static fn (TrackedExchange $exchange): bool => ExchangeStatus::Done === $exchange->status));
        $missedCalls = array_filter($exchanges, static fn (TrackedExchange $exchange): bool => ExchangeStatus::Missed === $exchange->status && Channel::Call === $exchange->channel && $exchange->at > $lastDone?->at);
        usort($missedCalls, static fn (TrackedExchange $one, TrackedExchange $other): int => $one->at <=> $other->at);

        return null === ($oldest = $missedCalls[0] ?? null) ? null : new self($oldest->at, $oldest->channel);
    }

    /**
     * @param array<TrackedExchange> $exchanges
     */
    private static function latestOf(array $exchanges): ?self
    {
        usort($exchanges, static fn (TrackedExchange $one, TrackedExchange $other): int => $other->at <=> $one->at);

        return null === ($last = $exchanges[0] ?? null) ? null : new self($last->at, $last->channel);
    }
}
