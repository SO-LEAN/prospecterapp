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
        $held = array_filter($exchanges, static fn (TrackedExchange $exchange): bool => $exchange->status->wasHeld());
        usort($held, static fn (TrackedExchange $one, TrackedExchange $other): int => $other->at <=> $one->at);

        return null === ($last = $held[0] ?? null) ? null : new self($last->at, $last->channel);
    }
}
