<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Organization\TrackFollowUp\TrackFollowUp;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeCancelled;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeCorrected;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeErased;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeEvent;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeKeptFor;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMarkedDone;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMarkedMissed;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMoved;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeNoLongerKeptFor;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeNoted;
use Prospecter\Core\Prospecting\Domain\Event\ExchangePlanned;
use Prospecter\Core\Prospecting\Domain\Event\OrganizationEvent;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStarted;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStopped;
use Prospecter\Core\Prospecting\Domain\Event\ToDoErased;
use Prospecter\Core\Prospecting\Domain\Event\ToDoEvent;
use Prospecter\Core\Prospecting\Domain\Event\ToDoKeptFor;
use Prospecter\Core\Prospecting\Domain\Event\ToDoNoLongerKeptFor;
use Prospecter\Core\Prospecting\Domain\Event\ToDoNoted;
use Prospecter\Core\Prospecting\Domain\Event\ToDoRevised;
use Prospecter\Core\Prospecting\Domain\Event\ToDoTickedOff;
use Prospecter\Core\Prospecting\Domain\Event\ToDoUnticked;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownToDo;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When an organization starts or stops being prospected, or when an exchange or a to-do it keeps changes, its
 * follow-up is recomputed: one command per organization concerned (ADR 0243).
 */
final readonly class TrackFollowUpPolicy implements Policy
{
    public function __construct(private HeldExchangeRetriever $exchanges, private ToDoListRetriever $toDos)
    {
    }

    /**
     * @return array<string, TrackFollowUp> by organization
     */
    public function __invoke(ProspectingStarted|ProspectingStopped|ExchangeNoted|ExchangePlanned|ExchangeMarkedDone|ExchangeMarkedMissed|ExchangeCancelled|ExchangeMoved|ExchangeCorrected|ExchangeKeptFor|ExchangeNoLongerKeptFor|ExchangeErased|ToDoNoted|ToDoRevised|ToDoTickedOff|ToDoUnticked|ToDoKeptFor|ToDoNoLongerKeptFor|ToDoErased $event): array
    {
        $exchange = $event instanceof ExchangeEvent ? $event->exchange->value : null;
        $commands = [];

        foreach ($this->organizationsConcernedBy($event) as $organization) {
            $commands[$organization] = new TrackFollowUp(
                accountId: $event->accountId->value,
                organizationId: $organization,
                executedAt: $event->occurredAt,
                exchangeId: $exchange,
            );
        }

        return $commands;
    }

    /**
     * @return list<string>
     */
    private function organizationsConcernedBy(OrganizationEvent|ExchangeEvent|ToDoEvent $event): array
    {
        return match (true) {
            $event instanceof OrganizationEvent => [$event->organization->value],
            $event instanceof ExchangeErased, $event instanceof ToDoErased => array_map(strval(...), $event->keptFor),
            $event instanceof ExchangeEvent => [...self::formerlyKeepingIn($event), ...$this->keepersOfExchange($event)],
            default => [...self::formerlyKeepingIn($event), ...$this->keepersOfToDo($event)],
        };
    }

    /**
     * @return list<string>
     */
    private static function formerlyKeepingIn(ExchangeEvent|ToDoEvent $event): array
    {
        return $event instanceof ExchangeNoLongerKeptFor || $event instanceof ToDoNoLongerKeptFor ? [$event->organization->value] : [];
    }

    /**
     * @return list<string>
     */
    private function keepersOfExchange(ExchangeEvent $event): array
    {
        return array_merge([], ...array_map(static fn (HeldExchange $exchange): array => $exchange->organizationIds, $this->exchanges->ofIds($event->accountId, [$event->exchange])));
    }

    /**
     * @return list<string>
     */
    private function keepersOfToDo(ToDoEvent $event): array
    {
        try {
            return $this->toDos->get($event->toDo)->organizationIds;
        } catch (UnknownToDo) {
            return [];
        }
    }
}
