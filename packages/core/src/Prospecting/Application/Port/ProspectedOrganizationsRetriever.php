<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

/**
 * Reads the organizations prospected in every account, without restoring them (ADR 0088), so that their follow-ups are
 * recomputed (ADR 0103).
 */
interface ProspectedOrganizationsRetriever
{
    /**
     * @return iterable<string, string> each organization's id, with the id of the account that prospects it
     */
    public function all(): iterable;
}
