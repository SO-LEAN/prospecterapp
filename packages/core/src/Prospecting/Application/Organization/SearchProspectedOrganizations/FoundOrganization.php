<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

use Prospecter\Core\Prospecting\Application\PossibleDuplicate;
use Prospecter\Core\SharedKernel\Application\Response\FileResponse;

/**
 * An organization in a list. It holds enough to recognize the organization and to place it on a map. It also names
 * the organizations it may be a duplicate of, and where the account stands with it: its last exchange held, its next
 * exchange, its open to-dos.
 */
final readonly class FoundOrganization
{
    /**
     * @param list<PossibleDuplicate> $possibleDuplicates
     * @param string|null             $lastExchangeChannel the channel of its last exchange held
     * @param string|null             $nextExchangeChannel the channel of its next exchange
     * @param string|null             $nextToDoDueOn       the day its earliest open to-do is due, `Y-m-d`
     */
    public function __construct(
        public string $id,
        public string $fullName,
        public ?string $postalCode,
        public ?string $city,
        public ?string $country,
        public ?FileResponse $logo,
        public ?float $longitude,
        public ?float $latitude,
        public array $possibleDuplicates,
        public ?\DateTimeImmutable $lastExchangeAt = null,
        public ?string $lastExchangeChannel = null,
        public ?\DateTimeImmutable $nextExchangeAt = null,
        public ?string $nextExchangeChannel = null,
        public ?string $nextToDoDueOn = null,
        public int $openToDos = 0,
        public int $contacts = 0,
    ) {
    }

    /**
     * The same organization, with where the account stands with it.
     */
    public function followedUp(?\DateTimeImmutable $lastExchangeAt, ?string $lastExchangeChannel, ?\DateTimeImmutable $nextExchangeAt, ?string $nextExchangeChannel, ?string $nextToDoDueOn, int $openToDos): self
    {
        return clone ($this, [
            'lastExchangeAt' => $lastExchangeAt,
            'lastExchangeChannel' => $lastExchangeChannel,
            'nextExchangeAt' => $nextExchangeAt,
            'nextExchangeChannel' => $nextExchangeChannel,
            'nextToDoDueOn' => $nextToDoDueOn,
            'openToDos' => $openToDos,
        ]);
    }
}
