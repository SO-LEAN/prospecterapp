<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Contract\Service\WhichHaveAConnectedCalendar;

final class KeptConnectedCalendars implements WhichHaveAConnectedCalendarOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $memberIds = [];

    /**
     * @param list<string> $memberIds
     */
    public function present(array $memberIds): void
    {
        $this->memberIds = $memberIds;
    }
}
