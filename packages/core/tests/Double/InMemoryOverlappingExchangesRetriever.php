<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Agenda\AgendaInterlocutors;
use Prospecter\Core\Prospecting\Application\Agenda\OverlappingExchanges;
use Prospecter\Core\Prospecting\Application\Port\OverlappingExchangesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\Slot;

/**
 * Reads the exchanges a prospector planned near a slot from the in-memory agenda, as the adapter reads them, with who
 * they are with.
 */
final readonly class InMemoryOverlappingExchangesRetriever implements OverlappingExchangesRetriever
{
    public function __construct(private InMemoryAgendaRetriever $agenda, private AgendaInterlocutors $agendaInterlocutors)
    {
    }

    public function near(Prospector $holder, Slot $slot): OverlappingExchanges
    {
        $planned = $this->agenda->plannedBy($holder, $slot->earliestStartOfAnOverlap(), $slot->end());
        $interlocutors = $this->agendaInterlocutors->of($holder, $planned);

        return new OverlappingExchanges($interlocutors->known($planned), $interlocutors);
    }
}
