<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;

/**
 * Reads a holding's subsidiaries by their ids, without restoring them (ADR 0088). A policy reads them to send one
 * command per subsidiary (ADR 0243).
 */
interface SubsidiaryIdsRetriever
{
    /**
     * Returns the ids of the organizations attached to this holding, in no particular order.
     *
     * @return list<string>
     */
    public function of(OrganizationId $holding): array;
}
