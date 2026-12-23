<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;

interface SubsidiaryIdsRetriever
{
    /**
     * @return list<string>
     */
    public function of(OrganizationId $holding): array;
}
