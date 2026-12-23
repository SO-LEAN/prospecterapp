<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Facts\PublishOpportunityFacts;

use Prospecter\Core\Sales\Application\Port\OpportunityFactsRetriever;
use Prospecter\Core\Sales\Contract\Event\OpportunityFactsChanged;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\OpportunityFactsResponse;
use Prospecter\Core\Sales\Domain\Event\OpportunityErased;
use Prospecter\Core\Sales\Domain\Event\OpportunityEvent;
use Prospecter\Core\SharedKernel\Application\Handler\EventHandler;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class PublishOpportunityFactsHandler implements EventHandler
{
    public function __construct(
        private OpportunityFactsRetriever $opportunityFactsRetriever,
        private Events $events,
    ) {
    }

    /**
     * @param OpportunityEvent<MemberId|null> $event
     */
    public function __invoke(OpportunityEvent $event): void
    {
        $facts = $this->factsOf($event);

        $this->events->publish(new OpportunityFactsChanged(
            $event->accountId->value,
            $facts->opportunityId,
            $facts->revision,
            $facts->present,
            $facts->stages,
            $facts->stagesEnteredAt,
            $facts->outcome,
            $facts->lossReason,
            $facts->closedAt,
            $event->occurredAt,
            $facts->organizationId,
            $facts->interlocutorId,
        ));
    }

    /**
     * @param OpportunityEvent<MemberId|null> $event
     */
    private function factsOf(OpportunityEvent $event): OpportunityFactsResponse
    {
        return $event instanceof OpportunityErased
            ? OpportunityFactsResponse::absent($event->opportunity->value, $event->organization?->value)
            : $this->opportunityFactsRetriever->of($event->accountId, $event->opportunity);
    }
}
