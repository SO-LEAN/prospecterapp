<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\MyDayLinksResource;
use App\Prospecting\Resource\ExchangeResource;
use App\Prospecting\TimelineResourceFactory;
use Prospecter\Core\Prospecting\Application\Agenda\MyDay;
use Prospecter\Core\Prospecting\Application\Agenda\ViewMyDay\ViewMyDay;
use Prospecter\Core\Prospecting\Application\Agenda\ViewMyDay\ViewMyDayOutput;

/**
 * Presents what Prospecting shows of the signed-in member's day: each exchange with its links, and who it is with, by
 * ids. The day says which of its exchanges are to handle at the time of the query. One presenter serves one call (ADR
 * 0085, 0217).
 */
final class MyDayPresenter implements ViewMyDayOutput
{
    public private(set) MyDay $myDay;

    /** @var array<string, ExchangeResource> by exchange id, today's and the next ones */
    public private(set) array $exchanges = [];

    public function __construct(
        private readonly TimelineResourceFactory $timelineResourceFactory,
        public readonly MyDayLinksResource $links,
        private readonly ViewMyDay $query,
    ) {
    }

    public function present(MyDay $myDay): void
    {
        $this->myDay = $myDay;
        $toHandle = $myDay->toHandleAt($this->query->at);

        foreach ([...$myDay->today, ...$myDay->next] as $exchange) {
            $this->exchanges[$exchange->id] = $this->timelineResourceFactory->createDayExchange($exchange, in_array($exchange->id, $toHandle, true));
        }
    }
}
