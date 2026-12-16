<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Where an account stands with one of its organizations: the last exchange held, the last conversation, the exchanges
 * planned, the to-dos still open, and its prospecting status. It is a projection, recomputed from the exchanges and
 * to-dos the organization keeps, and from the opportunities open, won or lost with it that Sales reports. Sales reports
 * them in no order, so the follow-up also keeps the opportunities lost and erased: an opportunity closed or erased is
 * never opened again, and an erased one is never won again.
 */
final readonly class FollowUp
{
    /**
     * @param list<Milestone>       $planned             the exchanges still planned, soonest first
     * @param list<OpportunityId>   $wonOpportunities
     * @param list<OpportunityId>   $erasedOpportunities
     * @param list<OpenOpportunity> $openOpportunities
     * @param list<OpportunityId>   $lostOpportunities
     */
    private function __construct(
        private AccountId $accountId,
        private OrganizationId $organization,
        private ?Milestone $lastExchange,
        private array $planned,
        private int $openToDos,
        private ?Due $nextDue,
        private ProspectingStatus $byExchanges,
        private ?Milestone $lastConversation,
        private array $wonOpportunities = [],
        private array $erasedOpportunities = [],
        private array $openOpportunities = [],
        private array $lostOpportunities = [],
    ) {
    }

    /**
     * @param list<TrackedExchange> $exchanges the exchanges the organization keeps
     * @param list<Due>             $openToDos when each to-do still open is due
     */
    public static function of(AccountId $accountId, OrganizationId $organization, array $exchanges, array $openToDos): self
    {
        return new self($accountId, $organization, Milestone::lastHeldAmong($exchanges), self::plannedOf($exchanges), count($openToDos), self::earliestOf($openToDos), ProspectingStatus::of($exchanges), Milestone::lastConversationAmong($exchanges));
    }

    /**
     * The same follow-up, recomputed, with the opportunities that the kept one knew.
     */
    public function keepingTheOpportunitiesOf(?self $kept): self
    {
        return null === $kept ? $this : clone ($this, [
            'wonOpportunities' => $kept->wonOpportunities,
            'erasedOpportunities' => $kept->erasedOpportunities,
            'openOpportunities' => $kept->openOpportunities,
            'lostOpportunities' => $kept->lostOpportunities,
        ]);
    }

    /**
     * The same follow-up, with the opportunities won with the organization, except those erased.
     *
     * @param list<OpportunityId> $opportunities
     */
    public function wonThrough(array $opportunities): self
    {
        return clone ($this, ['wonOpportunities' => array_values(array_filter($opportunities, $this->isNotErased(...)))]);
    }

    /**
     * The same follow-up, with the opportunities still open with the organization.
     *
     * @param list<OpenOpportunity> $opportunities
     */
    public function openThrough(array $opportunities): self
    {
        return clone ($this, ['openOpportunities' => array_values(array_filter($opportunities, fn (OpenOpportunity $open): bool => $this->isNotErased($open->id)))]);
    }

    /**
     * An opportunity erased before its win arrived stays erased.
     */
    public function winning(OpportunityId $opportunity): self
    {
        return clone ($this->wonThrough([...self::without($this->wonOpportunities, $opportunity), $opportunity]), ['openOpportunities' => self::stillOpenWithout($this->openOpportunities, $opportunity)]);
    }

    /**
     * Sales reports the facts in no order: an opportunity already closed or erased is not opened again, and facts older
     * than those kept change nothing.
     */
    public function opening(OpenOpportunity $opportunity): self
    {
        if ($this->knowsLaterFactsThan($opportunity)) {
            return $this;
        }

        return clone ($this, ['openOpportunities' => [...self::stillOpenWithout($this->openOpportunities, $opportunity->id), $opportunity]]);
    }

    private function knowsLaterFactsThan(OpenOpportunity $opportunity): bool
    {
        return array_any([...$this->wonOpportunities, ...$this->lostOpportunities, ...$this->erasedOpportunities], $opportunity->id->equals(...))
            || array_any($this->openOpportunities, static fn (OpenOpportunity $open): bool => $open->id->equals($opportunity->id) && $open->revision > $opportunity->revision);
    }

    /**
     * Whether an opportunity still open names the contact as its interlocutor.
     */
    public function hasAnOpenOpportunityWith(ContactId $contact): bool
    {
        return array_any($this->openOpportunities, static fn (OpenOpportunity $open): bool => true === $open->interlocutor?->equals($contact));
    }

    public function losing(OpportunityId $opportunity): self
    {
        return clone ($this, [
            'openOpportunities' => self::stillOpenWithout($this->openOpportunities, $opportunity),
            'lostOpportunities' => [...self::without($this->lostOpportunities, $opportunity), $opportunity],
        ]);
    }

    public function erasing(OpportunityId $opportunity): self
    {
        return clone ($this, [
            'wonOpportunities' => self::without($this->wonOpportunities, $opportunity),
            'openOpportunities' => self::stillOpenWithout($this->openOpportunities, $opportunity),
            'erasedOpportunities' => [...self::without($this->erasedOpportunities, $opportunity), $opportunity],
        ]);
    }

    /**
     * @param list<OpenOpportunity> $opportunities
     *
     * @return list<OpenOpportunity>
     */
    private static function stillOpenWithout(array $opportunities, OpportunityId $opportunity): array
    {
        return array_values(array_filter($opportunities, static fn (OpenOpportunity $open): bool => !$open->id->equals($opportunity)));
    }

    private function isNotErased(OpportunityId $opportunity): bool
    {
        return !array_any($this->erasedOpportunities, $opportunity->equals(...));
    }

    /**
     * @param list<OpportunityId> $opportunities
     *
     * @return list<OpportunityId>
     */
    private static function without(array $opportunities, OpportunityId $opportunity): array
    {
        return array_values(array_filter($opportunities, static fn (OpportunityId $one): bool => !$one->equals($opportunity)));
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

    /**
     * An opportunity won with the organization makes it a client, whatever its exchanges.
     */
    public function prospectingStatus(): ProspectingStatus
    {
        return [] === $this->wonOpportunities ? $this->byExchanges : ProspectingStatus::Client;
    }

    /**
     * Whether its status differs from the kept follow-up's. An organization without a kept follow-up was never
     * contacted.
     */
    public function changesTheStatusOf(?self $kept): bool
    {
        return $this->prospectingStatus() !== ($kept?->prospectingStatus() ?? ProspectingStatus::NeverContacted);
    }

    /**
     * How warm the relation is: hot while an opportunity is open with the organization, otherwise its last
     * conversation tells.
     */
    public function temperatureAsOf(\DateTimeImmutable $asOf): Temperature
    {
        return [] === $this->openOpportunities ? Temperature::since($this->lastConversation?->at, $asOf) : Temperature::Hot;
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
