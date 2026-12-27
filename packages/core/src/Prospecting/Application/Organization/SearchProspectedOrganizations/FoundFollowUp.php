<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

final readonly class FoundFollowUp
{
    /**
     * @param string|null $lastExchangeChannel a `Channel` value
     * @param string|null $nextExchangeChannel a `Channel` value
     * @param string|null $nextToDoDueOn       `Y-m-d`
     * @param string      $prospectingStatus   a `ProspectingStatus` value
     * @param string      $temperature         a `Temperature` value
     */
    public function __construct(
        public ?\DateTimeImmutable $lastExchangeAt,
        public ?string $lastExchangeChannel,
        public ?\DateTimeImmutable $nextExchangeAt,
        public ?string $nextExchangeChannel,
        public int $openToDos,
        public ?string $nextToDoDueOn,
        public string $prospectingStatus,
        public string $temperature,
    ) {
    }
}
