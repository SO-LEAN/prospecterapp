<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Organization\DetachFromHoldingNoLongerProspected\DetachFromHoldingNoLongerProspected;
use Prospecter\Core\Prospecting\Application\Port\SubsidiaryIdsRetriever;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStopped;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When the account stops prospecting a holding, its subsidiaries leave it, one command per subsidiary (ADR 0243).
 */
final readonly class DetachFromHoldingNoLongerProspectedPolicy implements Policy
{
    public function __construct(private SubsidiaryIdsRetriever $subsidiaries)
    {
    }

    /**
     * @return array<string, DetachFromHoldingNoLongerProspected> by subsidiary
     */
    public function __invoke(ProspectingStopped $event): array
    {
        $commands = [];

        foreach ($this->subsidiaries->of($event->organization) as $subsidiary) {
            $commands[$subsidiary] = new DetachFromHoldingNoLongerProspected(
                memberId: $event->by->value,
                holdingId: $event->organization->value,
                organizationId: $subsidiary,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }
}
