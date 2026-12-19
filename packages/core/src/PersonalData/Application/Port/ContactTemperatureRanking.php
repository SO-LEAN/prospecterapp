<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Port;

use Prospecter\Core\PersonalData\Application\Contact\SearchContacts\ByTemperature;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Port: the contacts ranked by temperature. Prospecting knows how warm the account's relation with each contact is
 * (ADR 0217). The API answers through an anticorruption adapter, which asks once for all the contacts (ADR 0089).
 */
interface ContactTemperatureRanking
{
    /**
     * @param list<PersonId> $contacts newest first
     *
     * @return list<PersonId> those with one of the temperatures asked, in the order asked, newest first on a tie
     */
    public function rankedAmong(array $contacts, MemberId $reader, ByTemperature $ranking): array;
}
