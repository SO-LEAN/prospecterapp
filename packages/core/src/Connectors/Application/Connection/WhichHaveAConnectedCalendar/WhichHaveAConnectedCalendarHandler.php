<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection\WhichHaveAConnectedCalendar;

use Prospecter\Core\Connectors\Application\Port\ConnectionStateRetriever;
use Prospecter\Core\Connectors\Contract\Service\WhichHaveAConnectedCalendar\WhichHaveAConnectedCalendar;
use Prospecter\Core\Connectors\Contract\Service\WhichHaveAConnectedCalendar\WhichHaveAConnectedCalendarOutput;
use Prospecter\Core\Connectors\Contract\Service\WhichHaveAConnectedCalendar\WhichHaveAConnectedCalendarService;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * A calendar is connected while its member's connection to Google is live. A connection to reconnect reaches nothing.
 */
final readonly class WhichHaveAConnectedCalendarHandler implements QueryHandler, WhichHaveAConnectedCalendarService
{
    public function __construct(private ConnectionStateRetriever $connections)
    {
    }

    public function __invoke(WhichHaveAConnectedCalendar $query, WhichHaveAConnectedCalendarOutput $output): void
    {
        $connections = $this->connections->ofMembers(array_map(static fn (string $member): MemberId => new MemberId($member), $query->memberIds), Provider::Google);

        $output->present($connections->live());
    }
}
