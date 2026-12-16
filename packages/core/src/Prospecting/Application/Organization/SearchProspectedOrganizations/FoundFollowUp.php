<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

/**
 * Where the account stands with an organization of a list: its last exchange held, its next exchange, its open to-dos,
 * its prospecting status, a value of `ProspectingStatus`, and its temperature, a value of `Temperature`.
 */
final readonly class FoundFollowUp
{
    /**
     * @param string|null $lastExchangeChannel the channel of its last exchange held
     * @param string|null $nextExchangeChannel the channel of its next exchange
     * @param string|null $nextToDoDueOn       the day its earliest open to-do is due, `Y-m-d`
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
