<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/**
 * An exchange as a follow-up names it: when it happens, and through which channel.
 */
final readonly class Milestone
{
    public function __construct(public \DateTimeImmutable $at, public Channel $channel)
    {
    }

    /**
     * The latest of the exchanges held, done or missed. None when none was held.
     *
     * @param list<TrackedExchange> $exchanges
     */
    public static function lastHeldAmong(array $exchanges): ?self
    {
        return self::latestOf(array_filter($exchanges, static fn (TrackedExchange $exchange): bool => $exchange->status->wasHeld()));
    }

    /**
     * The latest of the conversations: the exchanges the other side answered. None without one.
     *
     * @param list<TrackedExchange> $exchanges
     */
    public static function lastConversationAmong(array $exchanges): ?self
    {
        return self::latestOf(array_filter($exchanges, static fn (TrackedExchange $exchange): bool => $exchange->isAConversation()));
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
