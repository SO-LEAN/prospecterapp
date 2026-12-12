<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Where an account stands with one of its organizations: the last exchange held, the exchanges planned, and the
 * to-dos still open. It is a projection, recomputed from the exchanges and to-dos the organization keeps.
 */
final readonly class FollowUp
{
    /**
     * @param list<Milestone> $planned the exchanges still planned, soonest first
     */
    private function __construct(
        private AccountId $accountId,
        private OrganizationId $organization,
        private ?Milestone $lastExchange,
        private array $planned,
        private int $openToDos,
        private ?Due $nextDue,
    ) {
    }

    /**
     * @param list<TrackedExchange> $exchanges the exchanges the organization keeps
     * @param list<Due>             $openToDos when each to-do still open is due
     */
    public static function of(AccountId $accountId, OrganizationId $organization, array $exchanges, array $openToDos): self
    {
        return new self($accountId, $organization, self::lastHeldOf($exchanges), self::plannedOf($exchanges), count($openToDos), self::earliestOf($openToDos));
    }

    /**
     * @param list<TrackedExchange> $exchanges
     */
    private static function lastHeldOf(array $exchanges): ?Milestone
    {
        $held = array_filter($exchanges, static fn (TrackedExchange $exchange): bool => $exchange->status->wasHeld());
        usort($held, static fn (TrackedExchange $one, TrackedExchange $other): int => $other->at <=> $one->at);

        return null === ($last = $held[0] ?? null) ? null : new Milestone($last->at, $last->channel);
    }

    /**
     * @param list<TrackedExchange> $exchanges
     *
     * @return list<Milestone>
     */
    private static function plannedOf(array $exchanges): array
    {
        $planned = array_filter($exchanges, static fn (TrackedExchange $exchange): bool => ExchangeStatus::Planned === $exchange->status);
        usort($planned, static fn (TrackedExchange $one, TrackedExchange $other): int => $one->at <=> $other->at);

        return array_map(static fn (TrackedExchange $exchange): Milestone => new Milestone($exchange->at, $exchange->channel), $planned);
    }

    /**
     * @param list<Due> $dues
     */
    private static function earliestOf(array $dues): ?Due
    {
        return array_reduce($dues, static fn (?Due $earliest, Due $due): Due => null === $earliest || $due->comesBefore($earliest) ? $due : $earliest);
    }

    public function organization(): OrganizationId
    {
        return $this->organization;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function lastExchange(): ?Milestone
    {
        return $this->lastExchange;
    }

    /**
     * The first exchange still planned after the moment. One planned before it and never marked is no longer to come.
     */
    public function nextExchangeAsOf(\DateTimeImmutable $asOf): ?Milestone
    {
        return array_find($this->planned, static fn (Milestone $planned): bool => $planned->at > $asOf);
    }

    /**
     * The oldest call planned before the moment that nobody logged done, missed or cancelled. A call planned before
     * the last exchange held is no longer missed: the organization was met since.
     */
    public function missedCallAsOf(\DateTimeImmutable $asOf): ?Milestone
    {
        return array_find($this->planned, fn (Milestone $planned): bool => Channel::Call === $planned->channel && $planned->at < $asOf && $planned->at > $this->lastExchange?->at);
    }

    /**
     * The days since its last exchange held, from its day to the moment's day on the reader's clock. None without one.
     */
    public function quietDaysAsOf(\DateTimeImmutable $asOf): ?int
    {
        if (null === $this->lastExchange) {
            return null;
        }

        return self::dayOf($this->lastExchange->at->setTimezone($asOf->getTimezone()))->diff(self::dayOf($asOf))->days;
    }

    private static function dayOf(\DateTimeImmutable $moment): \DateTimeImmutable
    {
        return new \DateTimeImmutable($moment->format('Y-m-d'), new \DateTimeZone('UTC'));
    }

    public function openToDos(): int
    {
        return $this->openToDos;
    }

    /**
     * When the earliest open to-do is due, overdue or not.
     */
    public function nextDue(): ?Due
    {
        return $this->nextDue;
    }

    /**
     * A next step is an exchange still to come or a to-do still open.
     */
    public function hasNextStepAsOf(\DateTimeImmutable $asOf): bool
    {
        return null !== $this->nextExchangeAsOf($asOf) || $this->openToDos > 0;
    }
}
