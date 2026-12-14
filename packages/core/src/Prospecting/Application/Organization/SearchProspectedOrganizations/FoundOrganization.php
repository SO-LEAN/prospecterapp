<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

use Prospecter\Core\Prospecting\Application\PossibleDuplicate;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;
use Prospecter\Core\SharedKernel\Application\Response\FileResponse;

/**
 * An organization in a list. It holds enough to recognize the organization and to place it on a map. It also names
 * the organizations it may be a duplicate of, and how many contacts it has. The organizations list also gives where
 * the account stands with it, once its follow-up is kept, and the contacts its search found it by. Only that list
 * gives its prospecting status, a value of `ProspectingStatus`: without a follow-up yet, it was never contacted.
 */
final readonly class FoundOrganization
{
    /**
     * @param list<PossibleDuplicate> $possibleDuplicates
     * @param list<string>            $contactsFound      the ids of its contacts that the search found by their name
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
        public ?string $prospectingStatus = null,
    ) {
    }

    /**
     * The same organization, without a follow-up yet: nothing was exchanged with it.
     */
    public function neverContacted(): self
    {
        return clone ($this, ['prospectingStatus' => ProspectingStatus::NeverContacted->value]);
    }

    /**
     * The same organization, with where the account stands with it.
     */
    public function followedUp(FoundFollowUp $followUp, string $prospectingStatus): self
    {
        return clone ($this, ['followUp' => $followUp, 'prospectingStatus' => $prospectingStatus]);
    }

    /**
     * The same organization, with the contacts its search found it by.
     *
     * @param list<string> $contacts
     */
    public function foundBy(array $contacts): self
    {
        return clone ($this, ['contactsFound' => $contacts]);
    }
}
