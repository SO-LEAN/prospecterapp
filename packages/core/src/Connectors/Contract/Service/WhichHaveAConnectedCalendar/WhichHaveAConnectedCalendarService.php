<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Contract\Service\WhichHaveAConnectedCalendar;

/**
 * It refuses nothing: an unknown member is absent from the answer (ADR 0045, 0089).
 */
interface WhichHaveAConnectedCalendarService
{
    public function __invoke(WhichHaveAConnectedCalendar $query, WhichHaveAConnectedCalendarOutput $output): void;
}
