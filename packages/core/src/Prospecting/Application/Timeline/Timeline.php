<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Domain\Model\TimelineIntent;
use Prospecter\Core\Prospecting\Domain\Rule\TimelinePossibilities;

final readonly class Timeline
{
    /**
     * @param list<ExchangeInTimeline> $exchanges               the past ones most recent first, those to come soonest first
     * @param string|null              $next                    null when this slice is the last
     * @param int                      $toRedact                counts the whole timeline, not only the slice, and is zero in a contact's timeline
     * @param string|null              $contactToAttachHolderId null for an attached contact or an organization
     */
    public function __construct(
        public array $exchanges,
        public ?string $next,
        public int $toRedact,
        public ?string $contactToAttachHolderId = null,
    ) {
    }

    /**
     * @return list<string> the names of its `TimelineIntent`s
     */
    #[\NoDiscard]
    public function possibleIntentsFor(string $readerId): array
    {
        $toAttachByAnother = null !== $this->contactToAttachHolderId && $readerId !== $this->contactToAttachHolderId;

        return array_map(static fn (TimelineIntent $intent): string => $intent->name, TimelinePossibilities::given($toAttachByAnother));
    }

    /**
     * @return list<string> each once
     */
    #[\NoDiscard]
    public function campaignIds(): array
    {
        return array_values(array_unique(array_filter(array_map(static fn (ExchangeInTimeline $exchange): ?string => $exchange->campaignId, $this->exchanges))));
    }
}
