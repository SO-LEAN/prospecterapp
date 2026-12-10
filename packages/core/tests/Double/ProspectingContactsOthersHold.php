<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Port\ContactsOthersHold;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\KeptHolders;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\WhichContactsOthersHold;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\WhichContactsOthersHoldService;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The anticorruption adapter of the API, same code: it sees of Prospecting only the service it publishes.
 */
final readonly class ProspectingContactsOthersHold implements ContactsOthersHold
{
    public function __construct(private WhichContactsOthersHoldService $whichContactsOthersHoldService)
    {
    }

    /**
     * @param list<PersonId> $contacts
     */
    public function heldByOthersAmong(array $contacts, MemberId $reader): array
    {
        $kept = new KeptHolders();
        ($this->whichContactsOthersHoldService)(new WhichContactsOthersHold($reader->value, array_map(static fn (PersonId $contact): string => $contact->value, $contacts)), $kept);

        return array_map(static fn (string $id): PersonId => new PersonId($id), array_keys($kept->holders));
    }
}
