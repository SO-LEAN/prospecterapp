<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity;

use Prospecter\Core\Sales\Application\Port\ExchangeMomentsRetriever;
use Prospecter\Core\Sales\Domain\Rule\Asleep;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * How long each of an account's open opportunities has slept. An opportunity's last activity is its own, or the moment
 * of an exchange linked to it when that comes later, even one still to come.
 */
final readonly class SleepingDays
{
    public function __construct(private ExchangeMomentsRetriever $exchangeMoments)
    {
    }

    /**
     * @param list<OpportunitySheet> $open
     *
     * @return array<string, int> by opportunity id, the days each one that sleeps has slept
     */
    public function of(AccountId $accountId, array $open, \DateTimeImmutable $at, int $afterDays): array
    {
        $exchangeMoments = $this->exchangeMoments->momentsOf($accountId, self::linkedExchangesOf($open));
        $sleeping = [];
        foreach ($open as $opportunity) {
            $daysAsleep = Asleep::forDays(self::lastActivityOf($opportunity, $exchangeMoments), $at, $afterDays);
            if (null !== $daysAsleep) {
                $sleeping[$opportunity->id] = $daysAsleep;
            }
        }

        return $sleeping;
    }

    /**
     * @param list<OpportunitySheet> $opportunities
     *
     * @return list<string>
     */
    private static function linkedExchangesOf(array $opportunities): array
    {
        return array_values(array_unique(array_merge(...array_map(static fn (OpportunitySheet $opportunity): array => $opportunity->exchangeIds, $opportunities))));
    }

    /**
     * @param array<string, \DateTimeImmutable> $exchangeMoments by exchange id
     */
    private static function lastActivityOf(OpportunitySheet $opportunity, array $exchangeMoments): \DateTimeImmutable
    {
        $linked = array_values(array_intersect_key($exchangeMoments, array_flip($opportunity->exchangeIds)));

        return max([$opportunity->lastActivityAt, ...$linked]);
    }
}
