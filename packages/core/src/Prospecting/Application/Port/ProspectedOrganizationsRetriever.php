<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

interface ProspectedOrganizationsRetriever
{
    /**
     * @return iterable<string, string> the account's id by organization id
     */
    public function all(): iterable;
}
