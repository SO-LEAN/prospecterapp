<?php

declare(strict_types=1);

namespace App\Sales\AntiCorruption;

use Prospecter\Core\PersonalData\Contract\Service\WhichAreContacts\KeptContacts;
use Prospecter\Core\PersonalData\Contract\Service\WhichAreContacts\WhichAreContacts;
use Prospecter\Core\PersonalData\Contract\Service\WhichAreContacts\WhichAreContactsService;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Port\KnownContacts;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Anticorruption layer (ADR 0045, 0089, 0263). PersonalData tells whether a person is a contact of the account.
 */
final readonly class PersonalDataContacts implements KnownContacts
{
    public function __construct(private WhichAreContactsService $whichAreContactsService)
    {
    }

    public function isAContactOf(AccountId $accountId, ContactId $contact): bool
    {
        $kept = new KeptContacts();
        ($this->whichAreContactsService)(new WhichAreContacts([$contact->value], $accountId->value), $kept);

        return in_array($contact->value, $kept->personIds, true);
    }
}
