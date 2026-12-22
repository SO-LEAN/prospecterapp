<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

final readonly class Recipient
{
    public function __construct(
        public ContactId $contact,
        public RecipientStatus $status,
        public bool $missed = false,
        public ?string $reason = null,
        public ?string $exchangeId = null,
        public bool $erased = false,
        public ?\DateTimeImmutable $processedAt = null,
    ) {
    }

    public static function pending(ContactId $contact): self
    {
        return new self($contact, RecipientStatus::Pending);
    }

    #[\NoDiscard]
    public function processed(string $exchangeId, RecipientOutcome $outcome, \DateTimeImmutable $at): self
    {
        return new self($this->contact, RecipientStatus::Processed, RecipientOutcome::Missed === $outcome, exchangeId: $exchangeId, processedAt: $at);
    }

    #[\NoDiscard]
    public function dismissed(?string $reason): self
    {
        return new self($this->contact, RecipientStatus::Dismissed, reason: $reason);
    }

    /**
     * The exchange and the reason do not stay: both may say something about the person (ADR 0145).
     */
    #[\NoDiscard]
    public function erased(): self
    {
        return new self($this->contact, $this->isPending() ? RecipientStatus::Erased : $this->status, $this->missed, erased: true, processedAt: $this->processedAt);
    }

    #[\NoDiscard]
    public function withoutItsExchange(): self
    {
        return new self($this->contact, $this->status, $this->missed, $this->reason, erased: $this->erased, processedAt: $this->processedAt);
    }

    #[\NoDiscard]
    public function is(ContactId $contact): bool
    {
        return $this->contact->equals($contact);
    }

    #[\NoDiscard]
    public function isPending(): bool
    {
        return RecipientStatus::Pending === $this->status;
    }

    #[\NoDiscard]
    public function isProcessedBy(string $exchangeId): bool
    {
        return $exchangeId === $this->exchangeId;
    }
}
