<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application;

use Prospecter\Core\Prospecting\Domain\Model\FollowUpStanding;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\Prospecting\Domain\Rule\ToFollowUp;

/**
 * Where the account stands with one of its organizations, as its follow-up keeps it. Its status, its temperature, its
 * quiet days and its next step ask the rules the follow-up asks, at the moment of reading.
 */
final readonly class FollowUpSheet implements FollowUpStanding
{
    /**
     * @param string|null              $lastExchangeChannel the channel of its last exchange held
     * @param list<\DateTimeImmutable> $plannedAt           when the exchanges still planned happen
     * @param string                   $statusByExchanges   the value of `ProspectingStatus` its exchanges give
     * @param bool                     $won                 whether an opportunity was won with it
     * @param bool                     $opportunityOpen     whether an opportunity is still open with it
     * @param \DateTimeImmutable|null  $missedCallAt        when the oldest call marked missed since the last exchange done was planned
     */
    public function __construct(
        public string $organizationId,
        public ?\DateTimeImmutable $lastExchangeAt,
        public ?string $lastExchangeChannel,
        public array $plannedAt,
        public int $openToDos,
        public string $statusByExchanges,
        public bool $won,
        public ?\DateTimeImmutable $lastConversationAt,
        public bool $opportunityOpen,
        public ?\DateTimeImmutable $missedCallAt,
    ) {
    }

    /**
     * @return string a value of `ProspectingStatus`
     */
    #[\NoDiscard]
    public function prospectingStatus(): string
    {
        return ProspectingStatus::from($this->statusByExchanges)->unlessWon($this->won)->value;
    }

    /**
     * @return string a value of `Temperature`
     */
    #[\NoDiscard]
    public function temperatureAt(\DateTimeImmutable $at): string
    {
        return Temperature::of($this->opportunityOpen, $this->lastConversationAt, $at)->value;
    }

    #[\Override]
    public function organization(): OrganizationId
    {
        return new OrganizationId($this->organizationId);
    }

    #[\Override]
    public function missedCallAt(): ?\DateTimeImmutable
    {
        return $this->missedCallAt;
    }

    #[\Override]
    public function hasNextStepAsOf(\DateTimeImmutable $asOf): bool
    {
        return ToFollowUp::hasNextStep($this->plannedAt, $this->openToDos, $asOf);
    }

    #[\Override]
    public function quietDaysAsOf(\DateTimeImmutable $asOf): ?int
    {
        return ToFollowUp::quietDaysSince($this->lastExchangeAt, $asOf);
    }
}
