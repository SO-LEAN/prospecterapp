<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Prospecting\Resource\ExchangeResource;
use App\Prospecting\TimelineResourceFactory;
use Prospecter\Core\Prospecting\Application\Agenda\Interlocutors;
use Prospecter\Core\Prospecting\Application\Agenda\OverlappingExchanges;
use Prospecter\Core\Prospecting\Application\Agenda\ViewOverlappingExchanges\ViewOverlappingExchanges;
use Prospecter\Core\Prospecting\Application\Agenda\ViewOverlappingExchanges\ViewOverlappingExchangesOutput;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;

/**
 * Presents what Prospecting shows of the signed-in member's exchanges that overlap the slot of the query: each exchange
 * with its links, and who it is with, by ids. One presenter serves one call (ADR 0085, 0217).
 */
final class OverlappingExchangesPresenter implements ViewOverlappingExchangesOutput
{
    /** @var list<ExchangeInTimeline> the soonest first */
    public private(set) array $overlapping = [];

    public private(set) Interlocutors $interlocutors;

    /** @var array<string, ExchangeResource> by exchange id */
    public private(set) array $exchanges = [];

    public function __construct(private readonly TimelineResourceFactory $timelineResourceFactory, private readonly ViewOverlappingExchanges $query)
    {
    }

    public function present(OverlappingExchanges $near): void
    {
        $this->overlapping = $near->overlapping($this->query->startsAt, $this->query->durationInMinutes);
        $this->interlocutors = $near->interlocutors;

        foreach ($this->overlapping as $exchange) {
            $this->exchanges[$exchange->id] = $this->timelineResourceFactory->createExchange($exchange);
        }
    }
}
