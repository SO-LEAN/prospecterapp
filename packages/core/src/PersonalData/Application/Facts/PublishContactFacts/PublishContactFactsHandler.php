<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Facts\PublishContactFacts;

use Prospecter\Core\PersonalData\Application\Port\ContactFactsRetriever;
use Prospecter\Core\PersonalData\Contract\Event\ContactFactsChanged;
use Prospecter\Core\PersonalData\Domain\Event\PersonEvent;
use Prospecter\Core\SharedKernel\Application\Handler\EventHandler;
use Prospecter\Core\SharedKernel\Application\Port\Events;

final readonly class PublishContactFactsHandler implements EventHandler
{
    public function __construct(
        private ContactFactsRetriever $contactFactsRetriever,
        private Events $events,
    ) {
    }

    public function __invoke(PersonEvent $event): void
    {
        $facts = $this->contactFactsRetriever->of($event->person);

        if (null === $facts) {
            return;
        }

        $this->events->publish(new ContactFactsChanged(
            (string) $event->accountId,
            $facts->personId,
            $facts->revision,
            $facts->present,
            $facts->hasEmail,
            $facts->hasPhone,
            $facts->hasMobile,
            $facts->hasLinkedIn,
            $event->occurredAt,
        ));
    }
}
