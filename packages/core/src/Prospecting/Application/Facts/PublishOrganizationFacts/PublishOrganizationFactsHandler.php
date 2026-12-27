<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Facts\PublishOrganizationFacts;

use Prospecter\Core\Prospecting\Application\Port\OrganizationFactsRetriever;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationFactsChanged;
use Prospecter\Core\Prospecting\Domain\Event\OrganizationEvent;
use Prospecter\Core\SharedKernel\Application\Handler\EventHandler;
use Prospecter\Core\SharedKernel\Application\Port\Events;

final readonly class PublishOrganizationFactsHandler implements EventHandler
{
    public function __construct(
        private OrganizationFactsRetriever $organizationFactsRetriever,
        private Events $events,
    ) {
    }

    public function __invoke(OrganizationEvent $event): void
    {
        $facts = $this->organizationFactsRetriever->of($event->organization);

        $this->events->publish(new OrganizationFactsChanged(
            (string) $event->accountId,
            $facts->organizationId,
            $facts->revision,
            $facts->present,
            $facts->located,
            $facts->contacts,
            $facts->municipalityCode,
            $facts->country,
            $event->occurredAt,
        ));
    }
}
