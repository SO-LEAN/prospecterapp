<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Port;

use Prospecter\Core\PersonalData\Application\Contact\ReachedPersons;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\PersonalData\Domain\Exception\UnknownPerson;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;

interface PersonCardRetriever
{
    /**
     * @throws UnknownPerson when the person belongs to another account: the reader must not even learn that they exist
     */
    public function get(PersonId $id, Reader $reader): PersonCard;

    /**
     * In no particular order.
     *
     * @param list<PersonId> $ids
     *
     * @return list<PersonCard>
     */
    public function ofIds(array $ids, Reader $reader): array;

    /**
     * @param list<PersonId> $ids
     */
    public function reachedAmong(array $ids, Reader $reader): ReachedPersons;

    /**
     * @return list<PersonCard>
     */
    public function contactsWithPhoneNumber(PhoneNumber $phoneNumber, Reader $reader): array;
}
