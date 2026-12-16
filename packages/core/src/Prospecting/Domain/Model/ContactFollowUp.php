<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Where an account stands with one of its contacts: the last exchange held with them, done or missed, the last
 * conversation with them, and their prospecting status. It is a projection, recomputed from the exchanges with the contact.
 */
final readonly class ContactFollowUp
{
    private function __construct(
        private AccountId $accountId,
        private ContactId $contact,
        private ?Milestone $lastExchange,
        private ProspectingStatus $prospectingStatus,
        private ?Milestone $lastConversation,
    ) {
    }

    /**
     * @param list<TrackedExchange> $exchanges the exchanges with the contact
     */
    public static function of(AccountId $accountId, ContactId $contact, array $exchanges): self
    {
        return new self($accountId, $contact, Milestone::lastHeldAmong($exchanges), ProspectingStatus::of($exchanges), Milestone::lastConversationAmong($exchanges));
    }

    /**
     * How warm the relation is, from the last conversation with the contact.
     */
    public function temperatureAsOf(\DateTimeImmutable $asOf): Temperature
    {
        return Temperature::since($this->lastConversation?->at, $asOf);
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function contact(): ContactId
    {
        return $this->contact;
    }

    public function lastExchange(): ?Milestone
    {
        return $this->lastExchange;
    }

    /**
     * Whether its status differs from the kept follow-up's. A contact without a kept follow-up was never contacted.
     */
    public function changesTheStatusOf(?self $kept): bool
    {
        return $this->prospectingStatus !== ($kept->prospectingStatus ?? ProspectingStatus::NeverContacted);
    }

    /**
     * A contact is never a client: only an organization is.
     */
    public function prospectingStatus(): ProspectingStatus
    {
        return $this->prospectingStatus;
    }
}
