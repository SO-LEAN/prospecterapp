<?php

declare(strict_types=1);

namespace App\PersonalData\AntiCorruption;

use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Port\ContactsOthersHold;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\KeptHolders;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\WhichContactsOthersHold;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\WhichContactsOthersHoldService;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Anticorruption layer (ADR 0045, 0089). PersonalData lists the account's contacts. Prospecting tells which of them
 * wait for another member to attach them, in one call for all of them.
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
