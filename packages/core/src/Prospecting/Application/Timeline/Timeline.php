<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Domain\Model\TimelineIntent;
use Prospecter\Core\Prospecting\Domain\Rule\TimelinePossibilities;

/**
 * A slice of the exchanges with a contact or with an organization. The past ones come most recent first, and those to
 * come soonest first.
 */
final readonly class Timeline
{
    /**
     * @param list<ExchangeInTimeline> $exchanges
     * @param string|null              $next            the next slice's cursor, null when this one is the last
     * @param list<string>             $possibleIntents the names of what the timeline offers: ViewTimeline, LogExchange, PlanExchange
     * @param int                      $toRedact        how many of its exchanges still need redacting, counting all of them and not only the slice's. It is known while the timeline is read, and is zero in a contact's timeline
     */
    public function __construct(
        public array $exchanges,
        public ?string $next,
        public array $possibleIntents,
        public int $toRedact,
        public ?string $contactToAttachHolderId = null,
    ) {
    }

    /**
     * What the timeline offers its reader (`TimelinePossibilities`).
     *
     * @param string $readerId the id of the member who reads it
     *
     * @return list<string> the names of its `TimelineIntent`s
     */
    #[\NoDiscard]
    public function possibleIntentsFor(string $readerId): array
    {
        $toAttachByAnother = null !== $this->contactToAttachHolderId && $readerId !== $this->contactToAttachHolderId;

        return array_map(static fn (TimelineIntent $intent): string => $intent->name, TimelinePossibilities::given($toAttachByAnother));
    }

    /**
     * @return list<string> the ids of the campaigns its exchanges were logged in, each once
     */
    #[\NoDiscard]
    public function campaignIds(): array
    {
        return array_values(array_unique(array_filter(array_map(static fn (ExchangeInTimeline $exchange): ?string => $exchange->campaignId, $this->exchanges))));
    }

    /**
     * @param list<string> $possibleIntents what the timeline offers its reader, by name
     */
    #[\NoDiscard]
    public function offering(array $possibleIntents): self
    {
        return clone ($this, ['possibleIntents' => $possibleIntents]);
    }
}
