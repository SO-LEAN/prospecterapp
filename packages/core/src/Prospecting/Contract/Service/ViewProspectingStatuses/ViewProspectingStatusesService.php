<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewProspectingStatuses;

/**
 * A service Prospecting offers the other contexts (ADR 0045, 0089). It refuses nothing. An organization or a contact
 * the account has no follow-up of was never contacted.
 */
interface ViewProspectingStatusesService
{
    public function __invoke(ViewProspectingStatuses $query, ViewProspectingStatusesOutput $output): void;
}
