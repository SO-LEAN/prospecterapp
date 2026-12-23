<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use Prospecter\Core\Prospecting\Application\Agenda\AgendaInterlocutors;
use Prospecter\Core\Prospecting\Application\Agenda\OverlappingExchanges;
use Prospecter\Core\Prospecting\Application\Port\OverlappingExchangesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\Slot;

final readonly class DynamoOverlappingExchangesRetriever implements OverlappingExchangesRetriever
{
    public function __construct(private DynamoAgendaRetriever $agenda, private AgendaInterlocutors $agendaInterlocutors)
    {
    }

    public function near(Prospector $holder, Slot $slot): OverlappingExchanges
    {
        $planned = $this->agenda->plannedBy($holder, $slot->earliestStartOfAnOverlap(), $slot->end());
        $interlocutors = $this->agendaInterlocutors->of($holder, $planned);

        return new OverlappingExchanges($interlocutors->known($planned), $interlocutors);
    }
}
