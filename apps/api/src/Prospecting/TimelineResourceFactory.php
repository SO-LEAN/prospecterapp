<?php

declare(strict_types=1);

namespace App\Prospecting;

use App\Prospecting\Resource\CampaignOfExchangeResource;
use App\Prospecting\Resource\ExchangeLinksResource;
use App\Prospecting\Resource\ExchangeResource;
use App\Prospecting\Resource\TimelineLinksResource;
use App\Security\IntentLinks;
use App\Security\User;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use Prospecter\Core\Prospecting\Application\Agenda\ViewWhatIsToProcess\WhatIsToProcess;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\Timeline;

final readonly class TimelineResourceFactory
{
    public function __construct(private Links $links, private IntentLinks $intents)
    {
    }

    /**
     * @param array{string, string, string} $routes  the timeline's route, the route that logs an exchange in it and the route that plans one
     * @param array<string, string>         $subject the parameters that name whose timeline it is
     */
    public function createLinks(array $routes, array $subject, Timeline $response, string $readerId): TimelineLinksResource
    {
        [$timeline, $noteExchange, $planExchange] = $routes;
        $offered = $response->possibleIntentsFor($readerId);

        return new TimelineLinksResource(
            $this->links->to($timeline, $subject),
            null === $response->next ? null : $this->links->to($timeline, $subject + ['after' => $response->next]),
            $this->intents->shows('LogExchange', $offered, User::PERSONAL_DATA) ? $this->links->to($noteExchange, $subject) : null,
            $this->intents->shows('PlanExchange', $offered) ? $this->links->to($planExchange, $subject) : null,
        );
    }

    /**
     * @param list<string>          $offered       the intents the exchange offers its reader
     * @param array<string, string> $campaignNames by campaign id
     */
    public function createExchange(ExchangeInTimeline $exchange, array $offered = [], array $campaignNames = []): ExchangeResource
    {
        $link = fn (string $intent, string $route): ?LinkResource => $this->intents->shows($intent, $offered) ? $this->links->to($route, ['id' => $exchange->id]) : null;

        return $this->exchangeWith($exchange, new ExchangeLinksResource(
            $this->links->to('api_exchanges_show', ['id' => $exchange->id]),
            move: $link('MoveExchange', 'api_exchanges_move'),
            markDone: $link('MarkExchangeDone', 'api_exchanges_mark_done'),
            markMissed: $link('MarkExchangeMissed', 'api_exchanges_mark_missed'),
            cancel: $link('CancelExchange', 'api_exchanges_cancel'),
            campaign: $this->campaignOf($exchange, $campaignNames),
        ), $campaignNames);
    }

    public function createCalendarExchange(ExchangeInTimeline $exchange, bool $movable): ExchangeResource
    {
        $move = $movable ? $this->links->to('api_exchanges_move', ['id' => $exchange->id]) : null;

        return $this->exchangeWith($exchange, new ExchangeLinksResource($this->links->to('api_exchanges_show', ['id' => $exchange->id]), $move, campaign: $this->campaignOf($exchange)));
    }

    public function createDayExchange(ExchangeInTimeline $exchange, bool $toHandle): ExchangeResource
    {
        return $this->exchangeWith($exchange, new ExchangeLinksResource(
            $this->links->to('api_exchanges_show', ['id' => $exchange->id]),
            markDone: $toHandle ? $this->links->to('api_exchanges_mark_done', ['id' => $exchange->id]) : null,
            markMissed: $toHandle ? $this->links->to('api_exchanges_mark_missed', ['id' => $exchange->id]) : null,
            campaign: $this->campaignOf($exchange),
        ));
    }

    public function createExchangeToProcess(ExchangeInTimeline $exchange, WhatIsToProcess $toProcess): ExchangeResource
    {
        return $this->createExchange($exchange, $toProcess->possibleIntents[$exchange->id] ?? []);
    }

    /**
     * Only members who read the campaigns get the link (ADR 0152).
     *
     * @param array<string, string> $campaignNames by campaign id
     */
    private function campaignOf(ExchangeInTimeline $exchange, array $campaignNames = []): ?LinkResource
    {
        if (null === $exchange->campaignId || !isset($campaignNames[$exchange->campaignId]) || !$this->intents->holds(User::PERSONAL_DATA)) {
            return null;
        }

        return $this->links->to('api_campaigns_show', ['id' => $exchange->campaignId]);
    }

    /**
     * @param array<string, string> $campaignNames by campaign id
     */
    private function exchangeWith(ExchangeInTimeline $exchange, ExchangeLinksResource $links, array $campaignNames = []): ExchangeResource
    {
        return new ExchangeResource(
            id: $exchange->id,
            channel: $exchange->channel,
            direction: $exchange->direction,
            occurredAt: $exchange->occurredAt->format(\DateTimeInterface::ATOM),
            status: $exchange->status,
            canceller: $exchange->canceller,
            durationInMinutes: $exchange->durationInMinutes,
            text: $exchange->text,
            place: $exchange->place,
            link: $exchange->link,
            textFlagged: $exchange->textFlagged,
            textToRedact: $exchange->textToRedact,
            toRedact: $exchange->toRedact,
            organizationIds: $exchange->organizationIds,
            attachmentCount: $exchange->attachmentCount,
            campaign: null === $exchange->campaignId ? null : new CampaignOfExchangeResource($exchange->campaignId, $campaignNames[$exchange->campaignId] ?? null),
            contactToAttach: $exchange->withAContactToAttach,
            bookedByLink: $exchange->bookedByLink,
            importedFrom: $exchange->importedFrom,
            createdByAnAI: $exchange->createdByAnAI,
            links: $links,
        );
    }
}
