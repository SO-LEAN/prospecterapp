<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

use Prospecter\Core\Prospecting\Application\PossibleDuplicate;
use Prospecter\Core\SharedKernel\Application\Response\FileResponse;

final readonly class FoundOrganization
{
    /**
     * @param list<PossibleDuplicate> $possibleDuplicates
     * @param list<string>            $contactsFound      the contacts the search found by their name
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
        public array $contactsFound = [],
    ) {
    }

    public function followedUp(FoundFollowUp $followUp): self
    {
        return clone ($this, ['followUp' => $followUp]);
    }

    /**
     * @param list<string> $contacts
     */
    public function foundBy(array $contacts): self
    {
        return clone ($this, ['contactsFound' => $contacts]);
    }
}
