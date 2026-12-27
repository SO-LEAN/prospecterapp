<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class ContactFollowUp
{
    private function __construct(
        private AccountId $accountId,
        private ContactId $contact,
        private ?Milestone $lastExchange,
        private ProspectingStatus $prospectingStatus,
        private ?Milestone $lastConversation,
        private ?ContactStanding $standing,
    ) {
    }

    /**
     * @param list<TrackedExchange> $exchanges
     * @param ContactStanding|null  $standing  none once the account no longer knows the contact
     */
    public static function of(AccountId $accountId, ContactId $contact, array $exchanges, ?ContactStanding $standing = null): self
    {
        return new self($accountId, $contact, Milestone::lastHeldAmong($exchanges), ProspectingStatus::of($exchanges), Milestone::lastConversationAmong($exchanges), $standing);
    }

    public function standing(): ?ContactStanding
    {
        return $this->standing;
    }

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

    public function changesTheStatusOf(?self $kept): bool
    {
        return $this->prospectingStatus !== ($kept->prospectingStatus ?? ProspectingStatus::NeverContacted);
    }

    public function prospectingStatus(): ProspectingStatus
    {
        return $this->prospectingStatus;
    }
}
