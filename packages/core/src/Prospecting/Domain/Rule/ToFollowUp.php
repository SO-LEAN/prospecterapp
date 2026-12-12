<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\FollowUpReason;

/**
 * Tells which of an account's organizations to follow up.
 */
final class ToFollowUp
{
    public const int QUIET_FOR_DAYS = 14;

    /**
     * @param list<FollowUp> $followUps
     *
     * @return list<FollowUp>
     */
    #[\NoDiscard]
    public static function among(array $followUps, \DateTimeImmutable $asOf, int $quietForDays): array
    {
        $kept = array_values(array_filter($followUps, static fn (FollowUp $followUp): bool => null !== self::reasonFor($followUp, $asOf, $quietForDays)));
        usort($kept, static fn (FollowUp $one, FollowUp $other): int => self::compare($one, $other, $asOf));

        return $kept;
    }

    /**
     * The newest organization first on a tie: an organization's identifier grows with its creation.
     */
    private static function compare(FollowUp $one, FollowUp $other, \DateTimeImmutable $asOf): int
    {
        $byUrgency = self::urgencyOf($one, $asOf) <=> self::urgencyOf($other, $asOf);

        return 0 !== $byUrgency ? $byUrgency : $other->organization()->value <=> $one->organization()->value;
    }

    /**
     * The missed calls first, the oldest first, then the quietest.
     *
     * @return array{int, \DateTimeImmutable|int}
     */
    private static function urgencyOf(FollowUp $followUp, \DateTimeImmutable $asOf): array
    {
        $missedCall = $followUp->missedCallAsOf($asOf);

        return null === $missedCall ? [1, -($followUp->quietDaysAsOf($asOf) ?? 0)] : [0, $missedCall->at];
    }

    /**
     * A missed call comes first, whatever comes next. Otherwise, an organization without a next step is to follow up
     * once its last exchange held is the given days old. An organization never met is not.
     */
    #[\NoDiscard]
    public static function reasonFor(FollowUp $followUp, \DateTimeImmutable $asOf, int $quietForDays): ?FollowUpReason
    {
        return match (true) {
            null !== $followUp->missedCallAsOf($asOf) => FollowUpReason::MissedCall,
            !$followUp->hasNextStepAsOf($asOf) && ($followUp->quietDaysAsOf($asOf) ?? 0) >= $quietForDays => FollowUpReason::Quiet,
            default => null,
        };
    }
}
