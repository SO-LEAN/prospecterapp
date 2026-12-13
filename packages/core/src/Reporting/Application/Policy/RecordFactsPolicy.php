<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\Policy;

use Prospecter\Core\PersonalData\Contract\Event\ContactFactsChanged;
use Prospecter\Core\Prospecting\Contract\Event\ExchangeFactsChanged;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationFactsChanged;
use Prospecter\Core\Reporting\Application\RecordContactFacts\RecordContactFacts;
use Prospecter\Core\Reporting\Application\RecordExchangeFacts\RecordExchangeFacts;
use Prospecter\Core\Reporting\Application\RecordOpportunityFacts\RecordOpportunityFacts;
use Prospecter\Core\Reporting\Application\RecordOrganizationFacts\RecordOrganizationFacts;
use Prospecter\Core\Sales\Contract\Event\OpportunityFactsChanged;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When the facts of an organization, an exchange, a contact or an opportunity change, Reporting records them to count them
 * (ADR 0099).
 */
final readonly class RecordFactsPolicy implements Policy
{
    public function __invoke(OrganizationFactsChanged|ExchangeFactsChanged|ContactFactsChanged|OpportunityFactsChanged $event): RecordOrganizationFacts|RecordExchangeFacts|RecordContactFacts|RecordOpportunityFacts
    {
        return match (true) {
            $event instanceof OrganizationFactsChanged => new RecordOrganizationFacts(
                accountId: $event->accountId,
                organizationId: $event->organizationId,
                revision: $event->revision,
                present: $event->present,
                located: $event->located,
                municipalityCode: $event->municipalityCode,
                country: $event->country,
                executedAt: $event->occurredAt,
            ),
            $event instanceof ExchangeFactsChanged => new RecordExchangeFacts(
                accountId: $event->accountId,
                exchangeId: $event->exchangeId,
                revision: $event->revision,
                present: $event->present,
                status: $event->status,
                notedAt: $event->notedAt,
                executedAt: $event->occurredAt,
            ),
            $event instanceof ContactFactsChanged => new RecordContactFacts(
                accountId: $event->accountId,
                contactId: $event->personId,
                revision: $event->revision,
                present: $event->present,
                executedAt: $event->occurredAt,
            ),
            $event instanceof OpportunityFactsChanged => new RecordOpportunityFacts(
                accountId: $event->accountId,
                opportunityId: $event->opportunityId,
                revision: $event->revision,
                present: $event->present,
                stages: $event->stages,
                stagesEnteredAt: $event->stagesEnteredAt,
                outcome: $event->outcome,
                lossReason: $event->lossReason,
                closedAt: $event->closedAt,
                executedAt: $event->occurredAt,
            ),
        };
    }
}
