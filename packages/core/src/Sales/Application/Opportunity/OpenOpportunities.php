<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity;

use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Rule\Asleep;

/**
 * An account's open opportunities, with the facts of the exchanges linked to them.
 */
final readonly class OpenOpportunities
{
    /**
     * @param list<OpportunitySheet>      $opportunities   the oldest last activity first, then by name
     * @param array<string, ExchangeFact> $linkedExchanges by exchange id
     */
    private function __construct(
        public array $opportunities,
        private array $linkedExchanges,
    ) {
    }

    /**
     * @param list<OpportunitySheet>      $open
     * @param array<string, ExchangeFact> $linkedExchanges by exchange id
     */
    public static function byLastActivity(array $open, array $linkedExchanges): self
    {
        $unsorted = new self($open, $linkedExchanges);
        usort($open, static fn (OpportunitySheet $one, OpportunitySheet $other): int => [$unsorted->lastActivityOf($one), $one->name] <=> [$unsorted->lastActivityOf($other), $other->name]);

        return new self($open, $linkedExchanges);
    }

    /**
     * Its own, or the moment of an exchange linked to it when that comes later, even one still to come.
     */
    public function lastActivityOf(OpportunitySheet $opportunity): \DateTimeImmutable
    {
        $linked = array_map(fn (string $exchange): ?\DateTimeImmutable => ($this->linkedExchanges[$exchange] ?? null)?->heldAt(), $opportunity->exchangeIds);

        return max([$opportunity->lastActivityAt, ...array_filter($linked)]);
    }

    public function daysAsleepAt(OpportunitySheet $opportunity, \DateTimeImmutable $at, int $afterDays = Asleep::AFTER_DAYS): ?int
    {
        return Asleep::forDays($this->lastActivityOf($opportunity), $at, $afterDays);
    }

    /**
     * @return list<OpportunitySheet> the longest asleep first
     */
    public function sleepingAt(\DateTimeImmutable $at, int $afterDays): array
    {
        return array_values(array_filter($this->opportunities, fn (OpportunitySheet $opportunity): bool => null !== $this->daysAsleepAt($opportunity, $at, $afterDays)));
    }
}
