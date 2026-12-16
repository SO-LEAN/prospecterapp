<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ConsultProspectingStatuses;

/**
 * A service Prospecting offers the other contexts (ADR 0045, 0089). It refuses nothing. An organization or a contact
 * the account has no follow-up of was never contacted.
 */
interface ConsultProspectingStatusesService
{
    public function __invoke(ConsultProspectingStatuses $query, ConsultProspectingStatusesOutput $output): void;
}
