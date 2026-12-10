<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\HolderResource;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\KeptHolders;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\WhichContactsOthersHold;
use Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold\WhichContactsOthersHoldService;

/**
 * A part of the compositions that show contacts in a list (ADR 0217). Prospecting tells which contacts wait for
 * another member to attach them, in one batch. The members are named as PersonalData lets the reader read them.
 */
final readonly class HoldersOfContacts
{
    public function __construct(
        private WhichContactsOthersHoldService $whichContactsOthersHoldService,
        private PersonsOfAViewComposition $personsOfAView,
    ) {
    }

    /**
     * @param list<string> $contactIds
     *
     * @return array<string, HolderResource> by contact id, the contacts another member holds
     */
    public function read(string $reader, array $contactIds): array
    {
        $kept = new KeptHolders();
        ($this->whichContactsOthersHoldService)(new WhichContactsOthersHold($reader, $contactIds), $kept);
        $members = $this->personsOfAView->shownTo($reader, [], array_values($kept->holders));

        return array_map($members->holder(...), $kept->holders);
    }
}
