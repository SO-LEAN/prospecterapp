<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Event;

interface ReleasesEvents
{
    /**
     * @return list<DomainEvent> oldest first
     */
    public function releaseEvents(): array;
}
