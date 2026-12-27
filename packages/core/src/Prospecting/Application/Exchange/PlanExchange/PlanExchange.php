<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\PlanExchange;

final readonly class PlanExchange
{
    /**
     * @param string   $channel           a `Channel` value
     * @param int|null $durationInMinutes half an hour when null
     */
    public function __construct(
        public string $prospectorId,
        public string $id,
        public string $personId,
        public string $channel,
        public \DateTimeImmutable $plannedAt,
        public ?int $durationInMinutes,
        public ?string $agenda,
        public \DateTimeImmutable $executedAt,
        public ?string $place = null,
        public ?string $link = null,
        public bool $linkRequested = false,
        public bool $byAnAI = false,
    ) {
    }
}
