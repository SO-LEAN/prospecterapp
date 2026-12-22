<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts;

use Prospecter\Core\Prospecting\Domain\Model\ConversationPeriod;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;

/**
 * A part of the contacts' list that one read of an index gives, in its order. Every contact, the newest first. Or the
 * contacts of one temperature, from the coldest or from the warmest: a hot contact and a contact without a
 * conversation come the most recently known first; the others come by their last conversation, the oldest first from
 * the coldest, the latest first from the warmest, and the most recently known first on the same moment. Contacts known
 * at the same moment come the newest first.
 */
final readonly class ContactRange
{
    public const string NEWEST = 'newest';
    public const string COLDEST = 'coldest';
    public const string WARMEST = 'warmest';

    /**
     * @param ConversationPeriod|null $period the last conversations of the temperature, none for every contact or for a
     *                                        temperature no conversation gives
     */
    public function __construct(
        private string $order,
        private ?Temperature $temperature = null,
        private ?ConversationPeriod $period = null,
    ) {
    }

    public function order(): string
    {
        return $this->order;
    }

    public function temperature(): ?Temperature
    {
        return $this->temperature;
    }

    public function period(): ?ConversationPeriod
    {
        return $this->period;
    }

    public function holds(ListedContact $contact): bool
    {
        return match ($this->temperature) {
            null => true,
            Temperature::Hot => $contact->interlocutorOfAnOpenOpportunity,
            Temperature::None => !$contact->interlocutorOfAnOpenOpportunity && null === $contact->lastConversation,
            default => !$contact->interlocutorOfAnOpenOpportunity && null !== $contact->lastConversation && $this->periodHolds($contact->lastConversation),
        };
    }

    public function compare(ListedContact $one, ListedContact $other): int
    {
        $byConversation = null === $this->period ? 0 : ($this->fromTheWarmest() ? $other->lastConversation <=> $one->lastConversation : $one->lastConversation <=> $other->lastConversation);

        return $byConversation ?: ($other->knownSince <=> $one->knownSince ?: $other->personId <=> $one->personId);
    }

    private function fromTheWarmest(): bool
    {
        return self::WARMEST === $this->order;
    }

    private function periodHolds(\DateTimeImmutable $lastConversation): bool
    {
        return (null === $this->period?->since || $lastConversation >= $this->period->since) && (null === $this->period?->before || $lastConversation < $this->period->before);
    }
}
