<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

use Prospecter\Core\Prospecting\Domain\Model\FollowUpReason;
use Prospecter\Core\Prospecting\Domain\Model\FollowUpStanding;

/**
 * Tells which of an account's organizations to follow up.
 */
final class ToFollowUp
{
    public const int QUIET_FOR_DAYS = 14;

    /**
     * @template T of FollowUpStanding
     *
     * @param list<T> $followUps
     *
     * @return list<T>
     */
    #[\NoDiscard]
    public static function among(array $followUps, \DateTimeImmutable $asOf, int $quietForDays): array
    {
        $kept = array_values(array_filter($followUps, static fn (FollowUpStanding $followUp): bool => null !== self::reasonFor($followUp, $asOf, $quietForDays)));
        usort($kept, static fn (FollowUpStanding $one, FollowUpStanding $other): int => self::compare($one, $other, $asOf));

        return $kept;
    }

    /**
     * The newest organization first on a tie: an organization's identifier grows with its creation.
     */
    private static function compare(FollowUpStanding $one, FollowUpStanding $other, \DateTimeImmutable $asOf): int
    {
        $byUrgency = self::urgencyOf($one, $asOf) <=> self::urgencyOf($other, $asOf);

        return 0 !== $byUrgency ? $byUrgency : $other->organization()->value <=> $one->organization()->value;
    }

    /**
     * The missed calls first, the oldest first, then the quietest.
     *
     * @return array{int, \DateTimeImmutable|int}
     */
    private static function urgencyOf(FollowUpStanding $followUp, \DateTimeImmutable $asOf): array
    {
        $missedCallAt = $followUp->missedCallAt();

        return null === $missedCallAt ? [1, -($followUp->quietDaysAsOf($asOf) ?? 0)] : [0, $missedCallAt];
    }

    /**
     * A missed call comes first, whatever comes next. Otherwise, an organization without a next step is to follow up
     * once its last exchange held is the given days old. An organization never met is not.
     */
    #[\NoDiscard]
    public static function reasonFor(FollowUpStanding $followUp, \DateTimeImmutable $asOf, int $quietForDays): ?FollowUpReason
    {
        return match (true) {
            null !== $followUp->missedCallAt() => FollowUpReason::MissedCall,
            !$followUp->hasNextStepAsOf($asOf) && ($followUp->quietDaysAsOf($asOf) ?? 0) >= $quietForDays => FollowUpReason::Quiet,
            default => null,
        };
    }

    /**
     * The days from the last exchange held's day to the moment's day, on the reader's clock. None without one.
     */
    #[\NoDiscard]
    public static function quietDaysSince(?\DateTimeImmutable $lastHeld, \DateTimeImmutable $asOf): ?int
    {
        if (null === $lastHeld) {
            return null;
        }

        return self::dayOf($lastHeld->setTimezone($asOf->getTimezone()))->diff(self::dayOf($asOf))->days;
    }

    private static function dayOf(\DateTimeImmutable $moment): \DateTimeImmutable
    {
        return new \DateTimeImmutable($moment->format('Y-m-d'), new \DateTimeZone('UTC'));
    }

    /**
     * A next step is an exchange planned after the moment or a to-do still open. An exchange planned before the moment
     * and never marked is no longer to come.
     *
     * @param list<\DateTimeImmutable> $planned when the exchanges still planned happen
     */
    #[\NoDiscard]
    public static function hasNextStep(array $planned, int $openToDos, \DateTimeImmutable $asOf): bool
    {
        return array_any($planned, static fn (\DateTimeImmutable $at): bool => $at > $asOf) || $openToDos > 0;
    }
}
