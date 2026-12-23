<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Repository;

use Prospecter\Core\PersonalData\Domain\Exception\ReferenceTakenMeanwhile;
use Prospecter\Core\PersonalData\Domain\Exception\UnknownPerson;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\PersonResemblanceKey;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\EmailAlreadyUsed;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;

interface PersonRepository
{
    /**
     * @throws UnknownPerson
     */
    public function get(PersonId $id): Person;

    /**
     * In no particular order.
     *
     * @param list<PersonId> $ids
     *
     * @return list<Person>
     */
    public function ofIds(array $ids): array;

    public function remove(Person $person): void;

    /**
     * @return list<PersonId>
     */
    public function resembling(AccountId $accountId, PersonResemblanceKey $key, PersonId $except): array;

    public function isEmailUsed(AccountId $accountId, Purpose $purpose, Email $email, PersonId $except): bool;

    public function contactHoldingReference(AccountId $accountId, ExternalReference $reference, PersonId $except): ?Person;

    public function contactWithEmail(AccountId $accountId, Email $email): ?Person;

    /**
     * @throws EmailAlreadyUsed        when another person took the email meanwhile
     * @throws ReferenceTakenMeanwhile
     */
    public function save(Person $person): void;
}
