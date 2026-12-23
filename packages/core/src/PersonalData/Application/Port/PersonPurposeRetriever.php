<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Port;

use Prospecter\Core\PersonalData\Application\Contact\PersonPurposes;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;

interface PersonPurposeRetriever
{
    /**
     * In no particular order.
     *
     * @param list<PersonId> $ids
     */
    public function ofIds(array $ids): PersonPurposes;
}
