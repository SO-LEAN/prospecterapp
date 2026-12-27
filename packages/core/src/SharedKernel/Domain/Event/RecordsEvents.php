<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Event;

trait RecordsEvents
{
    /** @var list<DomainEvent> */
    private array $recordedEvents = [];

    /**
     * @return list<DomainEvent>
     */
    public function releaseEvents(): array
    {
        $released = $this->recordedEvents;
        $this->recordedEvents = [];

        return $released;
    }

    private function recordThat(DomainEvent $event): void
    {
        $this->recordedEvents[] = $event;
    }
}
