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

/**
 * Tells the other contexts an opportunity's facts each time something happens to it. It reads them as the
 * opportunity's service does, before the commit: the unit of work gives them when the command is about to write them.
 */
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
     * An erased opportunity is no longer read.
     *
     * @param OpportunityEvent<MemberId|null> $event
     */
    private function factsOf(OpportunityEvent $event): OpportunityFactsResponse
    {
        return $event instanceof OpportunityErased
            ? OpportunityFactsResponse::absent($event->opportunity->value, $event->organization?->value)
            : $this->opportunityFactsRetriever->of($event->accountId, $event->opportunity);
    }
}
