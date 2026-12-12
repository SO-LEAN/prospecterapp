<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

/**
 * What an opportunity is about: its name, the organization the member deals with (the client directly, or the IT
 * services company that offers the mission), the end client, often unknown at first, the interlocutor, and what it
 * would engage. It keeps the exchange it was opened from, if any.
 */
final readonly class Deal
{
    public function __construct(
        public OpportunityName $name,
        public OrganizationId $organization,
        public ?OrganizationId $endClient,
        public ?ContactId $interlocutor,
        public Engagement $engagement,
        public ?ExchangeId $openedFrom = null,
    ) {
    }

    #[\NoDiscard]
    public function withoutInterlocutor(): self
    {
        return new self($this->name, $this->organization, $this->endClient, null, $this->engagement, $this->openedFrom);
    }
}
