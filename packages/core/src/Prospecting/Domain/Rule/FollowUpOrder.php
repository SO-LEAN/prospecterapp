<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationOrder;

/**
 * Orders an account's follow-ups as a member asked, the newest organization first on a tie. An organization's
 * identifier grows with its creation, so it tells the newest. Without an exchange held, an organization comes first
 * from the oldest last exchange and last from the latest. By temperature, an organization never in conversation is
 * the coldest.
 */
final class FollowUpOrder
{
    /**
     * @param list<FollowUp> $followUps
     *
     * @return list<FollowUp>
     */
    #[\NoDiscard]
    public static function of(array $followUps, OrganizationOrder $order, bool $withoutNextStep, \DateTimeImmutable $asOf): array
    {
        $kept = $withoutNextStep
            ? array_filter($followUps, static fn (FollowUp $followUp): bool => !$followUp->hasNextStepAsOf($asOf))
            : $followUps;
        usort($kept, static fn (FollowUp $one, FollowUp $other): int => self::compare($one, $other, $order, $asOf));

        return $kept;
    }

    private static function compare(FollowUp $one, FollowUp $other, OrganizationOrder $order, \DateTimeImmutable $asOf): int
    {
        $byTheOrder = match ($order) {
            OrganizationOrder::Newest => 0,
            OrganizationOrder::LastExchangeAscending => self::lastExchangeOf($one) <=> self::lastExchangeOf($other),
            OrganizationOrder::LastExchangeDescending => self::lastExchangeOf($other) <=> self::lastExchangeOf($one),
            OrganizationOrder::Warmest => self::coldnessOf($one, $asOf) <=> self::coldnessOf($other, $asOf),
            OrganizationOrder::Coldest => self::coldnessOf($other, $asOf) <=> self::coldnessOf($one, $asOf),
        };

        return 0 !== $byTheOrder ? $byTheOrder : $other->organization()->value <=> $one->organization()->value;
    }

    private static function coldnessOf(FollowUp $followUp, \DateTimeImmutable $asOf): int
    {
        return $followUp->temperatureAsOf($asOf)->coldness();
    }

    /**
     * PHP compares null as lower than any moment, so a follow-up without a last exchange comes before the others.
     */
    private static function lastExchangeOf(FollowUp $followUp): ?\DateTimeImmutable
    {
        return $followUp->lastExchange()?->at;
    }
}
