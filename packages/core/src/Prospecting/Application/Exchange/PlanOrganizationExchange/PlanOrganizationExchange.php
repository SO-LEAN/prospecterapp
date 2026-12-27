<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\PlanOrganizationExchange;

final readonly class PlanOrganizationExchange
{
    /**
     * @param string|null $personId          none for the organization itself
     * @param string      $channel           a `Channel` value
     * @param int|null    $durationInMinutes half an hour when null
     */
    public function __construct(
        public string $prospectorId,
        public string $id,
        public string $organizationId,
        public ?string $personId,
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
