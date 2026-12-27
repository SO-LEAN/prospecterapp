<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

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
