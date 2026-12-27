<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

interface OrganizationsToLocateAgainRetriever
{
    /**
     * @return iterable<string>
     */
    public function all(): iterable;
}
