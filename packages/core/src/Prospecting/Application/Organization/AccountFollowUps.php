<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization;

use Prospecter\Core\Prospecting\Application\FollowUpSheet;
use Prospecter\Core\Prospecting\Domain\Model\FollowUpReason;
use Prospecter\Core\Prospecting\Domain\Rule\ToFollowUp;

final readonly class AccountFollowUps
{
    /**
     * @param list<FollowUpSheet>   $followUps
     * @param array<string, string> $names     full names by organization id
     */
    public function __construct(public array $followUps, public array $names)
    {
    }

    /**
     * @param int $quietForDays the days without an exchange held after which an organization without a next step is to
     *                          follow up
     *
     * @return list<FollowUpSheet> the missed calls first, the oldest first, then the organizations quiet for the longest
     */
    #[\NoDiscard]
    public function toFollowUpAt(\DateTimeImmutable $at, int $quietForDays): array
    {
        return ToFollowUp::among(array_values(array_filter($this->followUps, $this->isProspected(...))), $at, $quietForDays);
    }

    private function isProspected(FollowUpSheet $followUp): bool
    {
        return isset($this->names[$followUp->organizationId]);
    }

    /**
     * @return string `missedCall` or `quiet`, for an organization `toFollowUpAt()` keeps
     */
    #[\NoDiscard]
    public function reasonToFollowUp(FollowUpSheet $followUp, \DateTimeImmutable $at, int $quietForDays): string
    {
        return (ToFollowUp::reasonFor($followUp, $at, $quietForDays) ?? FollowUpReason::Quiet)->value;
    }

    #[\NoDiscard]
    public function nameOf(FollowUpSheet $followUp): string
    {
        return $this->names[$followUp->organizationId];
    }
}
