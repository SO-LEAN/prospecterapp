<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Port;

use Prospecter\Core\PersonalData\Application\Contact\PersonPurposes;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;

/**
 * Reads the account and the purpose persons are kept for, without restoring them (ADR 0088).
 */
interface PersonPurposeRetriever
{
    /**
     * Returns those of the persons that exist among these ids, in no particular order.
     *
     * @param list<PersonId> $ids
     */
    public function ofIds(array $ids): PersonPurposes;
}
