<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Agenda\AgendaInterlocutors;
use Prospecter\Core\Prospecting\Application\Agenda\Calendar;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\Port\CalendarRetriever;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\ContactPresence;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads a member's calendar in `GSI1`, from the links that `DynamoExchangeRepository` writes with every exchange
 * (`CALENDAR#<member>`). One query between two positions reads the period. It then reads the to-dos due in the period
 * (`DynamoToDoListRetriever`) and who the exchanges are with (`AgendaInterlocutors`). It does not restore the
 * exchanges (ADR 0088).
 */
final readonly class DynamoCalendarRetriever implements CalendarRetriever
{
    public function __construct(
        #[Target]
        private Table $prospectingTable,
        private DynamoToDoListRetriever $toDos,
        private AgendaInterlocutors $agendaInterlocutors,
    ) {
    }

    public function of(Prospector $holder, CalendarPeriod $period): Calendar
    {
        $held = $this->heldBy($holder, $period);
        $interlocutors = $this->agendaInterlocutors->of($holder, $held);

        return new Calendar($period->from, $period->until, $interlocutors->known($held), $this->toDos->dueIn($holder->id, $period), $interlocutors);
    }

    /**
     * @return list<ExchangeInTimeline>
     */
    private function heldBy(Prospector $holder, CalendarPeriod $period): array
    {
        $links = $this->prospectingTable->queryBetween(ExchangeKeys::calendar($holder->id->value), Table::BY_GSI1, ExchangeKeys::positionBefore($period->from), ExchangeKeys::positionBefore($period->until));
        $items = $this->prospectingTable->itemsInTheOrderOf(Typed::strings(array_column($links, 'SK')), ExchangeKeys::EXCHANGE);

        return array_map(static fn (array $item): ExchangeInTimeline => self::inTheCalendar(Typed::document($item['exchange']), $holder), $items);
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function inTheCalendar(array $document, Prospector $holder): ExchangeInTimeline
    {
        return DynamoTimelineRetriever::inTimeline($document, ContactPresence::ofTheContact(null !== $document['contact'], Typed::bool($document['contactForgotten'] ?? false)), $holder);
    }
}
