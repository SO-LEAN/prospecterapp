<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewProspectingStatuses;

interface ViewProspectingStatusesService
{
    public function __invoke(ViewProspectingStatuses $query, ViewProspectingStatusesOutput $output): void;
}
