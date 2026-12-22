<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity;

/**
 * An opportunity as the account's members read it (ADR 0263). It names its interlocutor by id only: PersonalData says
 * who they are.
 */
final readonly class OpportunitySheet
{
    /**
     * @param string             $stage           the stage it reached: `discovery`, `qualification`, `proposal`,
     *                                            `clientInterviews` or `negotiation`
     * @param int|null           $dailyRate       in euro cents
     * @param int|null           $estimatedAmount the daily rate times the days, in euro cents
     * @param list<StageInSheet> $stages          each stage it went through, in order
     * @param string|null        $outcome         `won` or `lost`, null while open
     * @param string|null        $lossReason      `price`, `timing`, `anotherCandidateChosen`, `projectAbandoned` or `other`
     * @param list<string>       $possibleIntents the names of the intents its state allows (`MoveOpportunity`,
     *                                            `WinOpportunity`, `LoseOpportunity`, `ReviseOpportunity`,
     *                                            `EraseOpportunity`, `LinkExchange`, `UnlinkExchange`)
     * @param \DateTimeImmutable $lastActivityAt  when a member last opened, moved or revised it, or linked an exchange
     *                                            to it
     * @param list<string>       $exchangeIds     the exchanges its timeline shows, in the order they were linked
     */
    public function __construct(
        public string $id,
        public string $accountId,
        public string $name,
        public string $organizationId,
        public ?string $endClientId,
        public ?string $interlocutorId,
        public ?string $openedFromExchangeId,
        public string $stage,
        public ?int $dailyRate,
        public ?\DateTimeImmutable $startsOn,
        public ?int $days,
        public ?int $estimatedAmount,
        public ?string $notes,
        public array $stages,
        public ?string $outcome,
        public ?string $lossReason,
        public ?string $lossComment,
        public ?\DateTimeImmutable $closedAt,
        public array $possibleIntents,
        public string $authorId,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $modifiedAt,
        public \DateTimeImmutable $lastActivityAt,
        public array $exchangeIds = [],
    ) {
    }

    /**
     * The days between the day it entered its stage and the day of the reading, both on the reader's calendar.
     */
    public function daysInStageAt(\DateTimeImmutable $at): int
    {
        $dayOf = static fn (\DateTimeImmutable $moment): \DateTimeImmutable => $moment->setTimezone($at->getTimezone())->setTime(0, 0);

        return (int) $dayOf($this->enteredItsStageAt())->diff($dayOf($at))->days;
    }

    public function enteredItsStageAt(): \DateTimeImmutable
    {
        return array_last($this->stages)->enteredAt ?? throw new \LogicException('An opportunity has entered a stage');
    }
}
