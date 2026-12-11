<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

use Prospecter\Core\Prospecting\Application\PossibleDuplicate;
use Prospecter\Core\SharedKernel\Application\Response\FileResponse;

/**
 * An organization in a list. It holds enough to recognize the organization and to place it on a map. It also names
 * the organizations it may be a duplicate of, and how many contacts it has. The organizations list also gives where
 * the account stands with it, once its follow-up is kept.
 */
final readonly class FoundOrganization
{
    /**
     * @param list<PossibleDuplicate> $possibleDuplicates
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
        public int $contacts,
        public ?FoundFollowUp $followUp = null,
    ) {
    }

    /**
     * The same organization, with where the account stands with it.
     */
    public function followedUp(FoundFollowUp $followUp): self
    {
        return clone ($this, ['followUp' => $followUp]);
    }
}
