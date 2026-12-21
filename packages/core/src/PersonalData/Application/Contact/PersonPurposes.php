<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact;

use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Rule\AccountContacts;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The account and the purpose each person asked is kept for. An unknown person is absent.
 */
final readonly class PersonPurposes
{
    /**
     * @param list<PersonPurpose> $persons
     */
    public function __construct(public array $persons)
    {
    }

    /**
     * @return list<string> the ids of the persons who are the account's contacts (`AccountContacts`)
     */
    public function contactsOf(AccountId $account): array
    {
        $contacts = array_filter($this->persons, static fn (PersonPurpose $person): bool => AccountContacts::include($account, new AccountId($person->accountId), Purpose::from($person->purpose)));

        return array_values(array_map(static fn (PersonPurpose $contact): string => $contact->personId, $contacts));
    }
}
